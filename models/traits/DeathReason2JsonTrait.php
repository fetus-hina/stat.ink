<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\DeathReason2;

/**
 * Represents DeathReason2 in the API responses and the API document
 */
#[InjectTo([DeathReason2::class])]
trait DeathReason2JsonTrait
{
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
                    'name' => Translator::translateToAll('app-death2', 'Unknown'),
                ],
        ];
    }
}
