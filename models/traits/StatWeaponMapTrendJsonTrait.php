<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\StatWeaponMapTrend;
use app\models\Weapon;
use app\models\openapi\Name;
use app\models\openapi\Util;

use function implode;

/**
 * Represents StatWeaponMapTrend in the API responses and the API document
 */
#[InjectTo([StatWeaponMapTrend::class])]
trait StatWeaponMapTrendJsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => implode("\n", [
                Yii::t('app-apidoc1', 'Trend information'),
                '',
                Yii::t('app-apidoc1', 'Weapons that were not used will not be output.'),
            ]),
            'properties' => [
                'rank' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'description' => Yii::t(
                        'app-apidoc1',
                        'Set in order from 1 in descending order of usage',
                    ),
                ],
                'use_pct' => [
                    'type' => 'number',
                    'description' => Yii::t(
                        'app-apidoc1',
                        'Use rate (%)',
                    ),
                ],
                'weapon' => static::oapiRef(Weapon::class),
            ],
            'example' => [
                static::openapiExample(),
            ],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            Weapon::class,
            Name::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        $weapon = Weapon::find()
            ->where(['key' => 'wakaba'])
            ->limit(1)
            ->one();
        return [
            'rank' => 1,
            'use_pct' => 1.23,
            'weapon' => TypeHelper::instanceOf($weapon, Weapon::class)->toJsonArray(),
        ];
    }
}
