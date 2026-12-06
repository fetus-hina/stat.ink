<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\ability\effect;

use Override;

use function max;

class v020700 extends v020600
{
    #[Override]
    public function getCalculatorVersion(): string
    {
        return '2.7.0';
    }

    #[Override]
    public function getSwimSpeedPct(): ?float
    {
        $x = $this->calcX('swim_speed_up', 120);
        if ($x === null) {
            return null;
        }
        $ninja = $this->calcX('ninja_squid', 1);
        if ($ninja === null) {
            return null;
        }
        $w = $this->getSwimSpeedBase() ?? 1;
        return (1 + $x) * ($ninja > 0 ? 0.9 : 1.0) * $w;
    }

    #[Override]
    public function getSpecialLossPct(): int|float|null
    {
        $x = $this->calcX('special_saver', 60);
        if ($x === null) {
            return null;
        }
        $w = $this->getSpecialLossPctBase();
        if ($w === null) {
            return null;
        }
        return max($w - $x, 0);
    }

    #[Override]
    public function getMarkingPct(): ?float
    {
        $x = $this->calcX('cold_blooded', 1);
        if ($x === null) {
            return null;
        }
        if ($x > 0) {
            return 0.50;
        }
        return 1.00;
    }

    #[Override]
    protected function getSpecialDurationDefaultSec(): int|float|null
    {
        return match ($this->battle->weapon->special->key ?? null) {
            null, '' => null,
            'barrier' => 5,
            'supersensor' => 9,
            default => 6,
        };
    }

    protected function getSpecialLossPctBase(): ?float
    {
        return match ($this->battle->weapon->key ?? null) {
            null, '' => null,
            '96gal_deco', 'bamboo14mk3', 'dynamo', 'dynamo_tesla', 'herocharger_replica', 'nova_neo', 'octoshooter_replica', 'splatcharger', 'splatscope', 'sshooter_collabo' => 0.75,
            '52gal', 'barrelspinner_deco', 'carbon', 'dynamo_burned', 'hissen', 'hotblaster_custom', 'l3reelgun_d', 'liter3k', 'liter3k_custom', 'liter3k_scope', 'liter3k_scope_custom', 'nova', 'prime_berry', 'splatcharger_wakame', 'splatroller_collabo', 'splatscope_wakame', 'splatspinner_collabo', 'splatspinner_repair', 'squiclean_g', 'sshooter_wasabi', 'wakaba' => 0.60,
            default => 0.40,
        };
    }

    protected function getSwimSpeedBase(): ?float
    {
        return match ($this->battle->weapon->key ?? null) {
            null, '' => null,
            'dynamo', 'dynamo_burned', 'dynamo_tesla', 'hydra', 'hydra_custom', 'liter3k', 'liter3k_custom', 'liter3k_scope', 'liter3k_scope_custom' => 0.9,
            default => 1.0,
        };
    }
}
