<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\Gender;
use app\models\SalmonMainWeapon2;
use app\models\SalmonPlayer2;
use app\models\SalmonPlayerBossKill2;
use app\models\Special2;
use app\models\Species2;
use app\models\openapi\Util;

use function array_map;
use function array_merge;
use function str_repeat;

/**
 * Represents SalmonPlayer2 in the API responses and the API document
 */
#[InjectTo([SalmonPlayer2::class])]
trait SalmonPlayer2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        if ($this->is_me) {
            $anonymize = false;
        } elseif ($this->getIsForceBlackouted()) {
            $anonymize = true;
        } else {
            $anonymize = false;
        }

        return [
            'splatnet_id' => $this->splatnet_id,
            'name' => $anonymize ? str_repeat('*', 10) : $this->name,
            'special' => $this->special_id !== null
                ? $this->special?->toJsonArray()
                : null,
            'rescue' => $this->rescue,
            'death' => $this->death,
            'golden_egg_delivered' => $this->golden_egg_delivered,
            'power_egg_collected' => $this->power_egg_collected,
            'species' => $this->species_id !== null
                ? $this->species?->toJsonArray()
                : null,
            'gender' => $this->gender_id !== null
                ? $this->gender?->toJsonArray()
                : null,
            'special_uses' => $this->specialUses !== []
                ? array_map(
                    static fn ($model): int => (int)$model->count,
                    $this->specialUses,
                )
                : null,
            'weapons' => $this->weapons !== []
                ? array_map(
                    static fn ($model): array => $model->weapon->toJsonArray(),
                    $this->weapons,
                )
                : null,
            'boss_kills' => $this->bossKills !== []
                ? array_map(
                    static fn ($model): array => $model->toJsonArray(),
                    $this->bossKills,
                )
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Player results'),
            'properties' => [
                'splatnet_id' => [
                    'type' => 'string',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Unique ID of the player'),
                ],
                'name' => [
                    'type' => 'string',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Player name'),
                ],
                'special' => array_merge(Special2::openApiSchema(), [
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'What special weapon assigned'),
                ]),
                'rescue' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Number of times rescued other players'),
                ],
                'death' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'Number of times rescued by other players',
                    ),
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
                'species' => array_merge(Species2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'gender' => array_merge(Gender::openApiSchema(), [
                    'nullable' => true,
                ]),
                'special_uses' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t(
                        'app-apidoc2',
                        'How many times special weapon used in each wave',
                    ),
                    'items' => [
                        'type' => 'integer',
                        'format' => 'int32',
                        'minimum' => 0,
                        'maximum' => 2,
                    ],
                    'minItems' => 1,
                    'maxItems' => 3,
                ],
                'weapons' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Weapons loaned in each wave'),
                    'items' => array_merge(SalmonMainWeapon2::openApiSchema(), [
                        'nullable' => true,
                    ]),
                    'minItems' => 1,
                    'maxItems' => 3,
                ],
                'boss_kills' => [
                    'type' => 'array',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc2', 'Number of kills the boss salmonid'),
                    'items' => static::oapiRef(SalmonPlayerBossKill2::class),
                ],
            ],
            'example' => [],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            SalmonPlayerBossKill2::class,
        ];
    }

    /**
     * @return array<mixed>
     */
    public static function openApiExample(): array
    {
        return [];
    }
}
