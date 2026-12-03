<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\ability\effect;

use Override;

use function ceil;

class v020600 extends v020500
{
    #[Override]
    public function getCalculatorVersion(): string
    {
        return '2.6.0';
    }

    #[Override]
    public function getInkUsePctMain(): ?float
    {
        $x = $this->calcX('ink_saver_main', 200 / 3);
        if ($x === null) {
            return null;
        }
        return 1 - $x;
    }

    #[Override]
    public function getInkUsePctSub(): ?float
    {
        $x = $this->calcX('ink_saver_sub', 600 / 7);
        if ($x === null) {
            return null;
        }
        return 1 - $x;
    }

    #[Override]
    public function getInkRecoverySec(): ?float
    {
        $x = $this->calcX('ink_recovery_up', 200 / 3);
        if ($x === null) {
            return null;
        }
        $f = 100 / (180 * (1 - $x));
        return ceil(100 / $f) / 60;
    }

    #[Override]
    public function getSpecialDurationSec(): ?float
    {
        $x = $this->calcX('special_duration_up', $this->getSpecialDurationUpPattern());
        if ($x === null) {
            return null;
        }
        $defSec = $this->getSpecialDurationDefaultSec();
        if ($defSec === null) {
            return null;
        }
        return (1 + $x) * $defSec;
    }

    protected function getSpecialDurationUpPattern(): int
    {
        switch ($this->battle->weapon->special->key ?? null) {
            case 'supershot':
            case 'bombrush':
                return static::SPECIAL_DURATION_60PCT;

            default:
                return static::SPECIAL_DURATION_40PCT;
        }
    }
}
