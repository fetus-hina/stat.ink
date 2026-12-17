<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\GearConfigurationSecondary;

/**
 * Represents GearConfigurationSecondary in the API responses and the API document
 */
#[InjectTo([GearConfigurationSecondary::class])]
trait GearConfigurationSecondaryJsonTrait
{
    /**
     * @return array<string, mixed>|null
     */
    public function toJsonArray(): ?array
    {
        return $this->ability !== null ? $this->ability->toJsonArray() : null;
    }
}
