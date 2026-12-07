<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show;

use Override;
use TypeError;
use Yii;
use app\actions\show\userStatNawabari\MapInked;
use app\actions\show\userStatNawabari\WinPctPoint;
use app\components\helpers\TypeHelper;
use app\models\Battle;
use app\models\Map;
use app\models\User;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction as BaseAction;

use function array_sum;
use function count;
use function implode;
use function is_bool;
use function max;
use function sprintf;
use function strnatcasecmp;
use function uasort;

/**
 * @property-read array<string, MapInked> $inkedData
 * @property-read list<WinPctPoint> $wpData
 */
final class UserStatNawabariAction extends BaseAction
{
    private User $user;

    #[Override]
    public function run(): string
    {
        $request = Yii::$app->getRequest();
        $user = User::findOne([
            'screen_name' => $request->get('screen_name'),
        ]);
        if ($user === null) {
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
     * @return array<string, MapInked>
     */
    public function getInkedData(): array
    {
        $inked = sprintf('(CASE %s END)', implode(' ', [
            'WHEN battle.is_win THEN (battle.my_point - turfwar_win_bonus.bonus)',
            'ELSE battle.my_point',
        ]));
        $rows = Battle::find()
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
        $stats = [];
        foreach ($rows as $row) {
            $row = TypeHelper::array($row);
            $stats[TypeHelper::string($row['map'])] = [
                'pct5' => self::floatOrNull($row['pct5']),
                'pct50' => self::floatOrNull($row['pct50']),
                'pct95' => self::floatOrNull($row['pct95']),
                'avg' => self::floatOrNull($row['avg']),
            ];
        }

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

        // The turf inked of each battle, newest first, by the stage key
        $inkedByMap = [];
        foreach ($query->asArray()->each(200) as $battle) {
            $battle = TypeHelper::array($battle);
            $mapKey = TypeHelper::string(TypeHelper::array($battle['map'])['key']);
            $bonus = TypeHelper::int(TypeHelper::array($battle['bonus'])['bonus']);
            $inkedByMap[$mapKey][] = max(
                0,
                TypeHelper::int($battle['my_point']) - ($battle['is_win'] === true ? $bonus : 0),
            );
        }

        $maps = [];
        foreach (Map::find()->all() as $map) {
            $mapInked = $inkedByMap[$map->key] ?? [];
            $mapStats = $stats[$map->key] ?? [];
            $maps[$map->key] = new MapInked(
                key: $map->key,
                name: Yii::t('app-map', $map->name),
                area: $map->area,
                inked: $mapInked,
                stats: $mapStats,
                avgInked: $mapInked !== []
                    ? array_sum($mapInked) / count($mapInked)
                    : ($mapStats['avg'] ?? null),
            );
        }

        uasort($maps, static fn (MapInked $a, MapInked $b): int => strnatcasecmp($a->name, $b->name));

        return $maps;
    }

    /**
     * @return list<WinPctPoint>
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

        $results = [];
        foreach ($query->asArray()->each(200) as $battle) {
            $isWin = TypeHelper::array($battle)['is_win'];
            $results[] = is_bool($isWin) ? $isWin : throw new TypeError('is_win is not a boolean');
        }

        return WinPctPoint::series($results, 'nawabari');
    }

    private static function floatOrNull(mixed $value): ?float
    {
        return $value === null ? null : TypeHelper::float($value);
    }
}
