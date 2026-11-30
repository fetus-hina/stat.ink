<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Battle;
use app\models\Map;
use app\models\User;
use stdClass;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_filter;
use function array_reverse;
use function array_slice;
use function array_sum;
use function count;
use function implode;
use function max;
use function sprintf;
use function strnatcasecmp;
use function uasort;

/**
 * @property-read array<string, stdClass> $inkedData
 * @property-read list<stdClass> $wpData
 */
class UserStatNawabariAction extends BaseAction
{
    private User $user;

    #[Override]
    public function run(): string
    {
        $request = Yii::$app->getRequest();
        $user = User::findOne([
            'screen_name' => $request->get('screen_name'),
        ]);
        if (!$user) {
            throw new NotFoundHttpException(Yii::t('app-show', 'Could not find user'));
        }
        $this->user = $user;

        return $this->controller->render('user-stat-nawabari', [
            'user' => $this->user,
            'inked' => $this->inkedData,
            'wp' => $this->wpData,
        ]);
    }

    /**
     * @return array<string, stdClass>
     */
    public function getInkedData(): array
    {
        $inked = sprintf('(CASE %s END)', implode(' ', [
            'WHEN battle.is_win THEN (battle.my_point - turfwar_win_bonus.bonus)',
            'ELSE battle.my_point',
        ]));
        $stats = Battle::find()
            ->innerJoinWith(['rule', 'bonus', 'map'])
            ->joinWith(['lobby'])
            ->andWhere([
                '{{battle}}.[[user_id]]' => $this->user->id,
                '{{rule}}.[[key]]' => 'nawabari',
            ])
            ->andWhere(['not', ['{{battle}}.[[is_win]]' => null]])
            ->andWhere(['not', ['{{battle}}.[[my_point]]' => null]])
            ->andWhere(['or',
                ['{{battle}}.[[lobby_id]]' => null],
                ['<>', '{{lobby}}.[[key]]', 'private'],
            ])
            ->groupBy(['{{battle}}.[[map_id]]'])
            ->orderBy(null)
            ->select([
                'map' => 'MAX({{map}}.[[key]])',
                'pct5' => "PERCENTILE_CONT(0.05) WITHIN GROUP (ORDER BY {$inked})",
                'pct50' => "PERCENTILE_CONT(0.50) WITHIN GROUP (ORDER BY {$inked})",
                'pct95' => "PERCENTILE_CONT(0.95) WITHIN GROUP (ORDER BY {$inked})",
                'avg' => "AVG({$inked})",
            ])
            ->asArray()
            ->createCommand()
            ->queryAll();
        $stats = ArrayHelper::map($stats, 'map', function (array $row): array {
            $result = [];
            foreach ($row as $k => $v) {
                if ($k !== 'map') {
                    $result[$k] = $v === null ? null : (float)$v;
                }
            }
            return $result;
        });

        $query = Battle::find()
            ->with(['rule', 'map', 'bonus'])
            ->innerJoinWith(['rule', 'map', 'bonus'])
            ->joinWith(['lobby'])
            ->andWhere([
                '{{battle}}.[[user_id]]' => $this->user->id,
                '{{rule}}.[[key]]' => 'nawabari',
            ])
            ->andWhere(['not', ['{{battle}}.[[is_win]]' => null]])
            ->andWhere(['not', ['{{battle}}.[[my_point]]' => null]])
            ->andWhere(['or',
                ['{{battle}}.[[lobby_id]]' => null],
                ['<>', '{{lobby}}.[[key]]', 'private'],
            ])
            ->orderBy('{{battle}}.[[id]] DESC');

        /** @var array<string, stdClass> $maps */
        $maps = [];
        foreach (Map::find()->all() as $map) {
            $maps[$map->key] = (object)[
                'key' => $map->key,
                'name' => Yii::t('app-map', $map->name),
                'area' => $map->area,
                'battles' => [],
                'stats' => $stats[$map->key] ?? [],
                'avgInked' => $stats[$map->key]['avg'] ?? null,
            ];
        }

        foreach ($query->asArray()->each(200) as $battle) {
            $battle = TypeHelper::array($battle);
            $tmp = $maps[TypeHelper::string(TypeHelper::array($battle['map'])['key'])];
            $bonus = TypeHelper::int(TypeHelper::array($battle['bonus'])['bonus']);
            $tmp->battles[] = (object)[
                'index' => -1 * count($tmp->battles),
                'inked' => max(
                    0,
                    TypeHelper::int($battle['my_point']) - ($battle['is_win'] ? $bonus : 0),
                ),
            ];
        }

        foreach ($maps as $map) {
            if ($map->battles) {
                $sum = array_sum(ArrayHelper::getColumn($map->battles, 'inked', false));
                $map->avgInked = $sum / count($map->battles);
            }
        }

        uasort($maps, fn (stdClass $a, stdClass $b): int => strnatcasecmp($a->name, $b->name));

        return $maps;
    }

    /**
     * @return list<stdClass>
     */
    public function getWPData(): array
    {
        $query = Battle::find()
            ->with(['rule'])
            ->innerJoinWith(['rule'])
            ->joinWith(['lobby'])
            ->andWhere([
                '{{battle}}.[[user_id]]' => $this->user->id,
                '{{rule}}.[[key]]' => 'nawabari',
            ])
            ->andWhere(['not', ['{{battle}}.[[is_win]]' => null]])
            ->andWhere(['or',
                ['{{battle}}.[[lobby_id]]' => null],
                ['<>', '{{lobby}}.[[key]]', 'private'],
            ])
            ->orderBy('{{battle}}.[[id]] DESC');

        $battles = [];
        foreach ($query->asArray()->each(200) as $battle) {
            $battle = TypeHelper::array($battle);
            $battles[] = (object)[
                'index' => -1 * count($battles),
                'is_win' => $battle['is_win'],
                'rule' => TypeHelper::string(TypeHelper::array($battle['rule'])['key']),
                'totalWP' => null,
                'movingWP' => null,
                'movingWP50' => null,
            ];
        }
        if (!$battles) {
            return [];
        }

        $battles = array_reverse($battles);
        $fMoving = function ($range, $currentIndex) use (&$battles): ?float {
            if ($currentIndex + 1 < $range) {
                return null;
            }

            $tmp = array_slice($battles, $currentIndex + 1 - $range, $range);
            $win = count(array_filter($tmp, fn ($a): bool => (bool)$a->is_win));
            return $win * 100 / $range;
        };
        $totalWin = 0;
        $totalCount = 0;
        foreach ($battles as $i => $battle) {
            ++$totalCount;
            if ($battle->is_win) {
                ++$totalWin;
            }
            $battle->totalWP = $totalWin * 100 / $totalCount;
            $battle->movingWP = $fMoving(20, $i);
            $battle->movingWP50 = $fMoving(50, $i);
        }

        return $battles;
    }
}
