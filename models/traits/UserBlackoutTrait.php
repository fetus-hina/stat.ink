<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\enums\BlackoutMode;
use app\models\User;

/**
 * Gives the settings of the users to black out the other players
 *
 * @property-read BlackoutMode $blackoutMode
 * @property-read BlackoutMode $blackoutListMode
 */
#[InjectTo([User::class])]
trait UserBlackoutTrait
{
    /**
     * Returns the blackout setting of the result images; an unknown value blacks out everyone else
     */
    public function getBlackoutMode(): BlackoutMode
    {
        // An unsaved user has no value until the default of the column applies
        return BlackoutMode::tryFrom($this->blackout ?? '') ?? BlackoutMode::Always;
    }

    /**
     * Returns the blackout setting of the details of Splatoon 2 battles; no value or an unknown one blacks
     * out everyone else
     */
    public function getBlackoutListMode(): BlackoutMode
    {
        return BlackoutMode::tryFrom($this->blackout_list ?? '') ?? BlackoutMode::Always;
    }
}
