<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\SalmonEvent2;
use app\models\SalmonWaterLevel2;
use app\models\SalmonWave2;
use app\models\openapi\Util;

use function array_merge;

/**
 * Represents SalmonWave2 in the API responses and the API document
 */
#[InjectTo([SalmonWave2::class])]
trait SalmonWave2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'known_occurrence' => $this->event_id !== null ? $this->event?->toJsonArray() : null,
            'water_level' => $this->water_id !== null ? $this->water?->toJsonArray() : null,
            'golden_egg_quota' => $this->golden_egg_quota,
            'golden_egg_appearances' => $this->golden_egg_appearances,
            'golden_egg_delivered' => $this->golden_egg_delivered,
            'power_egg_collected' => $this->power_egg_collected,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Wave information'),
            'properties' => [
                'known_occurrence' => array_merge(SalmonEvent2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'water_level' => array_merge(SalmonWaterLevel2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'golden_egg_quota' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 1,
                    'maximum' => 25,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Quota'),
                ],
                'golden_egg_appearances' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Golden Egg appearances'),
                ],
                'golden_egg_delivered' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Golden Eggs delivered'),
                ],
                'power_egg_collected' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Power Eggs collected'),
                ],
            ],
            'example' => static::openapiExample(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        return [
            'known_occurrence' => SalmonEvent2::openapiExample(),
            'water_level' => SalmonWaterLevel2::openapiExample(),
            'golden_egg_quota' => 21,
            'golden_egg_appearances' => 30,
            'golden_egg_delivered' => 24,
            'power_egg_collected' => 1200,
        ];
    }
}
