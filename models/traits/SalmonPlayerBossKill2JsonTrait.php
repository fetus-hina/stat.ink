<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\SalmonBoss2;
use app\models\SalmonPlayerBossKill2;
use app\models\openapi\Util;

/**
 * Represents SalmonPlayerBossKill2 in the API responses and the API document
 */
#[InjectTo([SalmonPlayerBossKill2::class])]
trait SalmonPlayerBossKill2JsonTrait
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
            'properties' => [
                'boss' => static::oapiRef(SalmonBoss2::class),
                'count' => [
                    'type' => 'integer',
                    'format' => 'int32',
                    'minimum' => 0,
                    'description' => Yii::t('app-apidoc2', 'Number of kills the boss salmonid'),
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
        return [
            'boss' => SalmonBoss2::openapiExample(),
            'count' => 42,
        ];
    }
}
