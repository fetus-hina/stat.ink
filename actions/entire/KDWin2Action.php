<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\entire;

use Override;
use Yii;
use app\actions\entire\kdWin\KDWinGrid;
use app\components\helpers\TypeHelper;
use app\models\KDWin2FilterForm;
use app\models\SplatoonVersion2;
use app\models\SplatoonVersionGroup2;
use app\models\StatWeapon2KdWinRate;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction;

use function array_filter;
use function array_map;
use function trim;

final class KDWin2Action extends ViewAction
{
    public const int KD_LIMIT = 16;

    #[Override]
    public function run(): ?string
    {
        $filter = Yii::createObject(KDWin2FilterForm::class);
        $filter->load(Yii::$app->request->getQueryParams());
        if ($filter->validate()) {
            if (TypeHelper::isBlank($filter->version)) {
                $latest = $this->getLatestVersionGroup();
                $filter->version = $latest->tag;
                $this->controller->redirect(
                    ['entire/kd-win2',
                        'filter' => array_filter(
                            $filter->attributes,
                            static fn (mixed $value): bool => trim(TypeHelper::stringOrNull($value) ?? '') !== '',
                        ),
                    ],
                );
                return null;
            }
        }

        return $this->controller->render('kd-win2', [
            'data' => $this->makeData($filter),
            'filter' => $filter,
        ]);
    }

    /**
     * @return array<string, array<int, array<int, array{battle: int, win: int}>>>
     */
    private function makeData(KDWin2FilterForm $filter): array
    {
        $table = StatWeapon2KdWinRate::tableName();
        $query = StatWeapon2KdWinRate::find()
            ->asArray()
            ->innerJoinWith('rule', false)
            ->applyFilter($filter)
            ->select([
                'rule' => 'MAX({{rule2}}.[[key]])',
                'kill' => "{{{$table}}}.[[kill]]",
                'death' => "{{{$table}}}.[[death]]",
                'battle' => "SUM({{{$table}}}.[[battles]])",
                'win' => "SUM({{{$table}}}.[[wins]])",
            ])
            ->groupBy([
                "{{{$table}}}.[[rule_id]]",
                "{{{$table}}}.[[kill]]",
                "{{{$table}}}.[[death]]",
            ]);

        $rows = [];
        foreach ($query->all() as $row) {
            $rows[TypeHelper::string($row['rule'])][] = [
                'kill' => TypeHelper::int($row['kill']),
                'death' => TypeHelper::int($row['death']),
                'battle' => TypeHelper::int($row['battle']),
                'win' => TypeHelper::int($row['win']),
            ];
        }

        return array_map(
            static fn (array $ruleRows): array => KDWinGrid::build($ruleRows, static::KD_LIMIT),
            $rows,
        );
    }

    public function getLatestVersionGroup(): SplatoonVersionGroup2
    {
        $version = SplatoonVersion2::findCurrentVersion();
        if ($version === null) {
            throw new ServerErrorHttpException(
                'Could not determinate current game version',
            );
        }

        return $version->group;
    }
}
