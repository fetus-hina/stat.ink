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
        switch ($this->battle->weapon->key ?? null) {
            case 'barrelspinner_remix':
            case 'bold_7':
            case 'h3reelgun_cherry':
            case 'longblaster_necro':
            case 'nova':
            case 'splatroller_corocoro':
            case 'splatspinner_repair':
                return 0.4;

            case 'nzap83':
            case 'promodeler_pg':
            case 'splatcharger_bento':
            case 'splatscope_bento':
                return 0.6;

            case 'splatspinner_collabo':
                return 0.75;

            default:
                return parent::getSpecialLossPctBase();
        }
    }
}
