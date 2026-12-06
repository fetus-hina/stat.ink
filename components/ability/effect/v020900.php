<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\ability\effect;

use Override;

final class v020900 extends v020800
{
    #[Override]
    public function getCalculatorVersion(): string
    {
        return '2.9.0';
    }

    #[Override]
    protected function getSpecialDurationDefaultSec(): int|float|null
    {
        return match ($this->battle->weapon->special->key ?? null) {
            'barrier' => 4.5,
            'daioika' => 5,
            default => parent::getSpecialDurationDefaultSec(),
        };
    }

    #[Override]
    protected function getSpecialDurationUpPattern(): int
    {
        return match ($this->battle->weapon->special->key ?? null) {
            'barrier', 'daioika' => static::SPECIAL_DURATION_60PCT,
            default => parent::getSpecialDurationUpPattern(),
        };
    }
}
