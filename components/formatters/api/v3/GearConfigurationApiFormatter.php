<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\models\GearConfiguration3;
use app\models\GearConfigurationSecondary3;
use yii\helpers\ArrayHelper;

use function array_map;

final class GearConfigurationApiFormatter
{
    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?GearConfiguration3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'primary_ability' => AbilityApiFormatter::toJson($model->ability, $fullTranslate),
            'secondary_abilities' => array_map(
                static fn (GearConfigurationSecondary3 $v): ?array => AbilityApiFormatter::toJson(
                    $v->ability,
                    $fullTranslate,
                ),
                ArrayHelper::sort(
                    $model->gearConfigurationSecondary3s,
                    static fn (GearConfigurationSecondary3 $a, GearConfigurationSecondary3 $b): int => $a->id <=> $b->id,
                ),
            ),
        ];
    }
}
