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
use app\models\Ability2;
use app\models\Brand2;
use app\models\openapi\Name;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * Represents Brand2 in the API responses and the API document
 */
#[InjectTo([Brand2::class])]
trait Brand2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-brand2', $this->name),
            'strength' => $this->strength !== null ? $this->strength->toJsonArray() : null,
            'weakness' => $this->weakness !== null ? $this->weakness->toJsonArray() : null,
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
            'description' => Yii::t('app-apidoc2', 'Brand information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Brand'),
                        'app-brand2',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'name' => static::oapiRef(Name::class),
                'strength' => array_merge(Ability2::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Common ability'),
                    'nullable' => true,
                ]),
                'weakness' => array_merge(Ability2::openApiSchema(), [
                    'description' => Yii::t('app-apidoc2', 'Uncommon ability'),
                    'nullable' => true,
                ]),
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
            Name::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        $models = static::find()
            ->with([
                'strength',
                'weakness',
            ])
            ->orderBy(['key' => SORT_ASC])
            ->all();
        return array_values(array_map(
            static fn ($model): array => $model->toJsonArray(),
            $models,
        ));
    }
}
