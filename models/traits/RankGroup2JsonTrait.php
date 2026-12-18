<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\RankGroup2;

/**
 * Represents RankGroup2 in the API responses and the API document
 */
#[InjectTo([RankGroup2::class])]
trait RankGroup2JsonTrait
{
    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-rank2', $this->name),
        ];
    }
}
