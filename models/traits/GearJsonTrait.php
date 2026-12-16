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
use app\models\Ability;
use app\models\Brand;
use app\models\Gear;
use app\models\GearType;
use app\models\openapi\Name;
use app\models\openapi\Util;

use function array_merge;

/**
 * Represents Gear in the API responses and the API document
 */
#[InjectTo([Gear::class])]
trait GearJsonTrait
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
            'name' => Translator::translateToAll('app-gear', $this->name),
            'primary_ability' => $this->ability->toJsonArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Gear information'),
            'properties' => [
                'key' => static::oapiKey(),
                'name' => static::oapiRef(Name::class),
                'type' => static::oapiRef(GearType::class),
                'brand' => array_merge(Brand::openApiSchema(), [
                    'description' => Yii::t('app-apidoc1', 'Brand information'),
                    'nullable' => true,
                ]),
                'primary_ability' => array_merge(Ability::openApiSchema(), [
                    'description' => Yii::t('app-apidoc1', 'Primary ability information'),
                    'nullable' => true,
                ]),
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
            GearType::class,
            Name::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        $model = static::find()
            ->andWhere(['key' => 'basic_tee'])
            ->limit(1)
            ->one();
        return [
            TypeHelper::instanceOf($model, static::class)->toJsonArray(),
        ];
    }
}
