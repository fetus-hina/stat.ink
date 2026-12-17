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
use app\models\DeathReason;
use app\models\DeathReasonType;
use app\models\openapi\Name;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use function array_merge;

use const SORT_ASC;

/**
 * Represents DeathReason in the API responses and the API document
 */
#[InjectTo([DeathReason::class])]
trait DeathReasonJsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->getTranslatedNameList(),
            'type' => $this->type !== null
                ? $this->type->toJsonArray()
                : [
                    'key' => null,
                    'name' => Translator::translateToAll('app-death', 'Unknown'),
                ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->orderBy([
                'type_id' => SORT_ASC,
                'key' => SORT_ASC,
            ])
            ->all();
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Death reason information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc1', 'Death Reason'),
                        static function (self $model): string {
                            $map = [
                                'main' => 'app-weapon',
                                'sub' => 'app-subweapon',
                                'special' => 'app-special',
                            ];
                            $type = $model->type?->key;
                            return $map[$type ?? ''] ?? 'app-death';
                        },
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'name' => static::oapiRef(Name::class),
                'type' => array_merge(DeathReasonType::openApiSchema(), [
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
        $model = static::find()
            ->where(['key' => 'hoko_shot'])
            ->limit(1)
            ->one();
        return [
            TypeHelper::instanceOf($model, static::class)->toJsonArray(),
        ];
    }
}
