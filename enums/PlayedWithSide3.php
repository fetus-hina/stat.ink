<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

/**
 * The side of the player that the Splatoon 3 battles are filtered by; the values are those of the filter form
 */
enum PlayedWithSide3: string
{
    case GoodGuys = 'good_guys';
    case BadGuys = 'bad_guys';

    /**
     * Returns the option of the filter
     */
    public function label(): string
    {
        return match ($this) {
            self::GoodGuys => Yii::t('app-filter', 'As an ally'),
            self::BadGuys => Yii::t('app-filter', 'As an enemy'),
        };
    }
}
