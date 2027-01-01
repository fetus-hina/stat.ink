<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * Whether the battle images are stored in Lepton; the values are those of config/lepton.php
 */
enum LeptonMode: string
{
    /**
     * JPEG only
     */
    case None = 'none';

    /**
     * Both JPEG and Lepton
     */
    case Both = 'both';

    /**
     * Lepton only
     */
    case Only = 'only';
}
