<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

/**
 * The order of the Splatoon 3 badge stats; the values are those of the order parameter of the page
 */
enum BadgeOrder3: string
{
    case Default = '';
    case Number = 'number';

    /**
     * Returns the name of the order for the tab
     */
    public function label(): string
    {
        return match ($this) {
            self::Default => Yii::t('app-show-v3', 'Default Order'),
            self::Number => Yii::t('app-show-v3', 'Highest First'),
        };
    }
}
