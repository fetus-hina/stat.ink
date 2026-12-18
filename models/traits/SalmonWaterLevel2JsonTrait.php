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
use app\models\SalmonWaterLevel2;
use app\models\openapi\Name;
use app\models\openapi\SplatNet2ID;
use app\models\openapi\Util;
use yii\helpers\ArrayHelper;

use const SORT_ASC;

/**
 * Represents SalmonWaterLevel2 in the API responses and the API document
 */
#[InjectTo([SalmonWaterLevel2::class])]
trait SalmonWaterLevel2JsonTrait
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
            'name' => Translator::translateToAll('app-salmon-tide2', $this->name),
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
            'description' => Yii::t('app-apidoc2', 'Water level information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc2', 'Water level'),
                        'app-salmon-tide2',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'splatnet' => static::oapiRef(SplatNet2ID::class),
                'name' => static::oapiRef(Name::class),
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
            SplatNet2ID::class,
            Name::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        return TypeHelper::instanceOf(static::findOne(['key' => 'low']), static::class)->toJsonArray();
    }
}
