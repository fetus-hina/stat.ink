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
use app\models\GameMode;
use app\models\Rule;
use app\models\openapi\Name;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_values;

use const SORT_ASC;

/**
 * Represents Rule in the API responses and the API document
 */
#[InjectTo([Rule::class])]
trait RuleJsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'mode' => $this->mode->toJsonArray(),
            'name' => Translator::translateToAll('app-rule', $this->name),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->with('mode')
            ->orderBy(['id' => SORT_ASC])
            ->all();
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Mode information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc1', 'Mode'),
                        'app-rule',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'mode' => static::oapiRef(GameMode::class),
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
            GameMode::class,
            Name::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        $values = static::find()
            ->with('mode')
            ->orderBy(['id' => SORT_ASC])
            ->all();
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            $values,
        ));
    }
}
