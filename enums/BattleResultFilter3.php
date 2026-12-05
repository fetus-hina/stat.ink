<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

/**
 * The virtual results that the Splatoon 3 battle filter selects; the values are those of the filter form
 *
 * The filter also takes the keys of result3 as they are; the values here start with "~" so as not to
 * collide with them. The cases are in the order of the options of the filter.
 */
enum BattleResultFilter3: string
{
    case NotWin = '~not_win';
    case WinOrLose = '~win_lose';
    case VirtualLose = '~lose';
    case NotDraw = '~not_draw';
    case Unknown = '~unknown';

    /**
     * Returns the option of the filter
     */
    public function label(): string
    {
        return match ($this) {
            self::NotWin => Yii::t('app-filter', 'Not Winning'),
            self::WinOrLose => Yii::t('app-filter', 'Victory or Defeat'),
            self::VirtualLose => Yii::t('app-filter', 'Consider to be Defeated'),
            self::NotDraw => Yii::t('app-filter', 'Not Draws'),
            self::Unknown => Yii::t('app-filter', 'Unknown Result'),
        };
    }
}
