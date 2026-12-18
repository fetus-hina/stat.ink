<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeZone;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\DateTimeFormatter;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Translator;
use app\models\Map;
use app\models\openapi\DateTime;
use app\models\openapi\Name;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * Represents Map in the API responses and the API document
 */
#[InjectTo([Map::class])]
trait MapJsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-map', $this->name),
            'area' => $this->area,
            'release_at' => DateTimeFormatter::dateTimeToJsonTime(
                DateTimeHelper::parse($this->release_at),
                new DateTimeZone('Etc/UTC'),
            ),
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
            'description' => Yii::t('app-apidoc1', 'Mode information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc1', 'Stage'),
                        'app-map',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'name' => static::oapiRef(Name::class),
                'area' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'nullable' => true,
                    'description' => Yii::t('app-apidoc1', 'Total area'),
                ],
                'release_at' => array_merge(DateTime::openApiSchema(), [
                    'description' => Yii::t('app-apidoc1', 'Date and time when ready to play'),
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
        $values = static::find()
            ->orderBy(['key' => SORT_ASC])
            ->all();
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            $values,
        ));
    }
}
