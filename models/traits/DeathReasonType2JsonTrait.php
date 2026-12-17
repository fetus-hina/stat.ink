<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\DeathReasonType2;

/**
 * Represents DeathReasonType2 in the API responses and the API document
 */
#[InjectTo([DeathReasonType2::class])]
trait DeathReasonType2JsonTrait
{
    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-death2', $this->name),
        ];
    }
}
