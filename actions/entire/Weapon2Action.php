<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use Yii;
use app\actions\entire\weapons2\Distribution;
use app\components\helpers\TypeHelper;
use app\models\Map2;
use app\models\Rule2;
use app\models\StatWeapon2Result;
use app\models\Weapon2;
use app\models\Weapon2StageFilterForm;
use app\models\query\Map2Query;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use yii\web\ViewAction;

use function array_map;

use const SORT_ASC;

final class Weapon2Action extends ViewAction
{
    public ?Weapon2 $weapon = null;
    public ?Rule2 $rule = null;

    #[Override]
    public function init(): void
    {
        parent::init();

        $request = Yii::$app->request;
        $this->weapon = Weapon2::findOne(['key' => $request->get('weapon')]);
        $this->rule = Rule2::findOne(['key' => $request->get('rule')]);
        if ($this->weapon === null || $this->rule === null) {
            throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
        }
    }

    #[Override]
    public function run(): string
    {
        $maps = Map2::getSortedMap(function (Map2Query $query): void {
            if ($this->rule?->key !== 'nawabari') {
                $query->excludeMystery();
            }
        });

        $stageFilter = Yii::createObject(Weapon2StageFilterForm::class);
        $stageFilter->load(Yii::$app->request->getQueryParams()) && $stageFilter->validate();

        $winRate = ArrayHelper::map(
            StatWeapon2Result::find()
                ->innerJoinWith('map', false)
                ->andWhere([
                    'stat_weapon2_result.weapon_id' => $this->weapon?->id,
                    'stat_weapon2_result.rule_id' => $this->rule?->id,
                ])
                ->applyFilter($stageFilter)
                ->groupBy('stat_weapon2_result.map_id')
                ->select([
                    'map' => 'MAX(map2.key)',
                    'battles' => 'SUM(stat_weapon2_result.battles)',
                    'wins' => 'SUM(stat_weapon2_result.wins)',
                ])
                ->asArray()
                ->all(),
            'map',
            static fn (array $row): array => [
                'win' => TypeHelper::int($row['wins']),
                'lose' => TypeHelper::int($row['battles']) - TypeHelper::int($row['wins']),
            ],
        );

        $kills = $this->getDistributions('kill', $stageFilter);
        $deaths = $this->getDistributions('death', $stageFilter);
        $specials = $this->getDistributions('special', $stageFilter);
        $assists = $this->getDistributions('assist', $stageFilter);

        return $this->controller->render('weapon2', [
            'stageFilter' => $stageFilter,
            'weapon' => $this->weapon,
            'rule' => $this->rule,
            'maps' => $maps,
            'winRate' => $winRate,
            'kills' => $kills,
            'deaths' => $deaths,
            'specials' => $specials,
            'assists' => $assists,
        ]);
    }

    /**
     * The number of battles with each count of the column (kill, death, special or assist), by stage
     *
     * @param 'kill'|'death'|'special'|'assist' $column
     * @return array<string, Distribution>
     */
    private function getDistributions(string $column, Weapon2StageFilterForm $stageFilter): array
    {
        $rows = StatWeapon2Result::find()
            ->innerJoinWith('map', false)
            ->andWhere([
                'stat_weapon2_result.weapon_id' => $this->weapon?->id,
                'stat_weapon2_result.rule_id' => $this->rule?->id,
            ])
            ->applyFilter($stageFilter)
            ->groupBy(['stat_weapon2_result.map_id', "stat_weapon2_result.{$column}"])
            ->select([
                'map' => 'MAX(map2.key)',
                $column => "stat_weapon2_result.{$column}",
                'battles' => 'SUM(stat_weapon2_result.battles)',
            ])
            ->orderBy([
                'map' => SORT_ASC,
                $column => SORT_ASC,
            ])
            ->asArray()
            ->all();

        $byMap = [];
        foreach ($rows as $row) {
            $row = TypeHelper::array($row);
            $byMap[TypeHelper::string($row['map'])][] = [
                'times' => TypeHelper::int($row[$column]),
                'battles' => TypeHelper::int($row['battles']),
            ];
        }

        return array_map(static fn (array $rows): Distribution => new Distribution($rows), $byMap);
    }
}
