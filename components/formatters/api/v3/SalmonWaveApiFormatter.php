<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\formatters\api\v3;

use app\components\formatters\api\v3\traits\FloatValTrait;
use app\models\SalmonWave3;

use function array_map;
use function array_values;

final class SalmonWaveApiFormatter
{
    use FloatValTrait;

    /**
     * @param SalmonWave3[] $models
     * @return list<array<string, mixed>|null>|null
     */
    public static function allToJson(array $models, bool $fullTranslate = false): ?array
    {
        return array_map(
            static fn (?SalmonWave3 $model): ?array => self::toJson($model, $fullTranslate),
            array_values($models),
        );
    }

    /**
     * @return ($model is null ? null : array<string, mixed>)
     */
    public static function toJson(?SalmonWave3 $model, bool $fullTranslate = false): ?array
    {
        if ($model === null) {
            return null;
        }

        return [
            'tide' => SalmonTideApiFormatter::toJson($model->tide, $fullTranslate),
            'event' => SalmonEventApiFormatter::toJson($model->event, $fullTranslate),
            'golden_quota' => $model->golden_quota,
            'golden_delivered' => $model->golden_delivered,
            'golden_appearances' => $model->golden_appearances,
            'danger_rate' => self::floatVal($model->danger_rate),
            'special_uses' => SalmonSpecialUseApiFormatter::allToJson(
                $model->salmonSpecialUse3s,
                $fullTranslate,
            ),
        ];
    }
}
