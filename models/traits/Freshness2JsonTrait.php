<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\Freshness2;

/**
 * Represents Freshness2 in the API responses and the API document
 */
#[InjectTo([Freshness2::class])]
trait Freshness2JsonTrait
{
    /**
     * @return array<string, string>
     */
    public function toJsonArray(): array
    {
        return Translator::translateToAll('app-freshness2', $this->name);
    }
}
