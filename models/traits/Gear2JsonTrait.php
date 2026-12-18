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
use app\components\helpers\TypeHelper;
use app\models\Ability2;
use app\models\Brand2;
use app\models\Gear2;
use app\models\GearType;
use app\models\openapi\Name;
use app\models\openapi\SplatNet2ID;
use app\models\openapi\Util;

use function array_map;
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * Represents Gear2 in the API responses and the API document
 */
#[InjectTo([Gear2::class])]
trait Gear2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type->toJsonArray(),
            'brand' => $this->brand->toJsonArray(),
            'name' => Translator::translateToAll('app-gear2', $this->name),
            'primary_ability' => $this->ability !== null ? $this->ability->toJsonArray() : null,
            'splatnet' => $this->splatnet,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $row = static::find()
            ->orderBy(['key' => SORT_ASC])
            ->limit(1)
            ->one();

        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Gear information'),
            'properties' => [
                'key' => static::oapiKey(),
                'type' => static::oapiRef(GearType::class),
                'brand' => static::oapiRef(Brand2::class),
                'name' => static::oapiRef(Name::class),
                'primary_ability' => array_merge(Ability2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'splatnet' => static::oapiRef(SplatNet2ID::class),
            ],
            'example' => [
                TypeHelper::instanceOf($row, static::class)->toJsonArray(),
            ],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            Ability2::class,
            Brand2::class,
            GearType::class,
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
                ->orderBy(['key' => SORT_ASC])
                ->limit(5)
                ->all(),
        ));
    }
}
