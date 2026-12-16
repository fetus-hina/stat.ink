<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\MainPowerUp2;
use app\models\Special2;
use app\models\Subweapon2;
use app\models\Weapon2;
use app\models\WeaponType2;
use app\models\openapi\Name;
use app\models\openapi\SplatNet2ID;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * Represents Weapon2 in the API responses and the API document
 */
#[InjectTo([Weapon2::class])]
trait Weapon2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'splatnet' => $this->splatnet,
            'type' => $this->type->toJsonArray(),
            'name' => Translator::translateToAll('app-weapon2', $this->name),
            'sub' => $this->subweapon->toJsonArray(),
            'special' => $this->special->toJsonArray(),
            'reskin_of' => $this->id === $this->canonical_id
                ? null
                : $this->canonical->key,
            'main_ref' => $this->id === $this->main_group_id
                ? $this->key
                : $this->mainReference->key,
            'main_power_up' => $this->mainPowerUp->toJsonArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->orderBy(['key' => SORT_ASC])
            ->all();

        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Weapon information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Weapon'),
                        'app-weapon2',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'splatnet' => static::oapiRef(SplatNet2ID::class),
                'type' => static::oapiRef(WeaponType2::class),
                'name' => static::oapiRef(Name::class),
                'sub' => static::oapiRef(Subweapon2::class),
                'special' => static::oapiRef(Special2::class),
                'reskin_of' => array_merge(static::oapiKey(), [
                    'description' => Yii::t(
                        'app-apidoc2',
                        'If it is a weapon that only looks different, like the Hero series, ' .
                        'this points to the original weapon.',
                    ),
                    'nullable' => true,
                ]),
                'main_ref' => array_merge(static::oapiKey(), [
                    'description' => Yii::t('app-apidoc2', 'This points to the main weapon.'),
                ]),
                'main_power_up' => static::oapiRef(MainPowerUp2::class),
            ],
            'example' => $values[0]->toJsonArray(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            MainPowerUp2::class,
            Special2::class,
            Subweapon2::class,
            WeaponType2::class,
            Name::class,
            SplatNet2ID::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            static::find()
                ->andWhere(['key' => [
                    'heroshooter_replica',
                    'octoshooter_replica',
                    'sshooter',
                    'sshooter_becchu',
                    'sshooter_collabo',
                ],
                ])
                ->orderBy(['splatnet' => SORT_ASC])
                ->all(),
        ));
    }
}
