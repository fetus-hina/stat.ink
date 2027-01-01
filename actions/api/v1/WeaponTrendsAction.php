<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v1;

use Override;
use Yii;
use app\components\formatters\api\DecimalApiFormatter;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use app\models\StatWeaponMapTrend;
use app\models\api\v1\WeaponTrendsGetForm as Form;
use yii\web\ViewAction as BaseAction;

use function implode;

final class WeaponTrendsAction extends BaseAction
{
    #[Override]
    public function init(): void
    {
        parent::init();
        Yii::$app->language = 'en-US';
    }

    /**
     * @return array<mixed>
     */
    #[Override]
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = 'json';

        $form = Yii::createObject(Form::class);
        $form->load(Yii::$app->getRequest()->get(), '');
        if (!$form->validate()) {
            $response->statusCode = HttpStatus::BadRequest->value;
            return [
                'error' => $form->getErrors(),
            ];
        }

        $query = StatWeaponMapTrend::find()
            ->with(['weapon', 'weapon.subweapon', 'weapon.special'])
            ->where([
                'stat_weapon_map_trend.rule_id' => $form->ruleId,
                'stat_weapon_map_trend.map_id' => $form->mapId,
            ])
            ->orderBy(implode(', ', [
                'stat_weapon_map_trend.battles DESC',
                'stat_weapon_map_trend.weapon_id',
            ]));

        $totalCount = TypeHelper::intOrNull((clone $query)->orderBy(null)->sum('stat_weapon_map_trend.battles')) ?? 0;
        $json = [];
        $rank = 0;
        $lastCount = null;
        foreach ($query->all() as $i => $row) {
            if ($row->battles !== $lastCount) {
                $rank = $i + 1;
                $lastCount = $row->battles;
            }
            $json[] = [
                'rank' => $rank,
                'use_pct' => $totalCount > 0
                    ? DecimalApiFormatter::toJson($row->battles * 100 / $totalCount)
                    : null,
                'weapon' => $row->weapon->toJsonArray(),
            ];
        }

        return $json;
    }
}
