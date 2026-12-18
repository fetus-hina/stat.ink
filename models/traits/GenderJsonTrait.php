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
use app\models\Gender;
use app\models\openapi\Name;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_values;
use function strtolower;

use const SORT_ASC;

/**
 * Represents Gender in the API responses and the API document
 */
#[InjectTo([Gender::class])]
trait GenderJsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => strtolower($this->name),
            'iso5218' => $this->id,
            'name' => Translator::translateToAll('app', $this->name),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Gender information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Gender'),
                        'app',
                        $values,
                        static fn (self $model): string => strtolower($model->name),
                    ),
                    ArrayHelper::getColumn(
                        $values,
                        static fn (self $model): string => strtolower($model->name),
                        false,
                    ),
                ),
                'iso5218' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'description' => Yii::t('app-apidoc2', 'Sex code defined in ISO 5218'),
                ],
                'name' => static::oapiRef(Name::class),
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
    public static function openApiExample(): array
    {
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            static::find()
                ->orderBy(['id' => SORT_ASC])
                ->all(),
        ));
    }
}
