<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\ability\effect;

use Override;

class v020800 extends v020700
{
    #[Override]
    public function getCalculatorVersion(): string
    {
        return '2.8.0';
    }

    #[Override]
    protected function getSpecialLossPctBase(): ?float
    {
        return match ($this->battle->weapon->key ?? null) {
            'barrelspinner_remix', 'bold_7', 'h3reelgun_cherry', 'longblaster_necro', 'nova', 'splatroller_corocoro', 'splatspinner_repair' => 0.4,
            'nzap83', 'promodeler_pg', 'splatcharger_bento', 'splatscope_bento' => 0.6,
            'splatspinner_collabo' => 0.75,
            default => parent::getSpecialLossPctBase(),
        };
    }
}
