<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\GearConfiguration;

use function array_map;

/**
 * Represents GearConfiguration in the API responses and the API document
 */
#[InjectTo([GearConfiguration::class])]
trait GearConfigurationJsonTrait
{
    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'gear' => $this->gear !== null ? $this->gear->toJsonArray() : null,
            'primary_ability' => $this->primaryAbility !== null ? $this->primaryAbility->toJsonArray() : null,
            'secondary_abilities' => $this->secondaries !== []
                ? array_map(
                    static fn ($o): ?array => $o->toJsonArray(),
                    $this->secondaries,
                )
                : null,
        ];
    }
}
