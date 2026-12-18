<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\SalmonBoss2;
use app\models\SalmonBossAppearance2;
use app\models\openapi\Util;

/**
 * Represents SalmonBossAppearance2 in the API responses and the API document
 */
#[InjectTo([SalmonBossAppearance2::class])]
trait SalmonBossAppearance2JsonTrait
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'boss' => $this->boss->toJsonArray(),
            'count' => (int)$this->count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Boss information'),
            'properties' => [
                'boss' => static::oapiRef(SalmonBoss2::class),
                'count' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'How many appearance'),
                ],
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
            SalmonBoss2::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openapiExample(): array
    {
        $boss = TypeHelper::instanceOf(SalmonBoss2::findOne(['key' => 'steelhead']), SalmonBoss2::class);
        return [
            'boss' => $boss->toJsonArray(),
            'count' => 42,
        ];
    }
}
