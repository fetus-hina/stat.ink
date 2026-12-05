<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

/**
 * Why a Splatoon 3 battle is left out of the global stats
 */
enum EntireStatsExclusionReason3
{
    case NotAutomated;
    case IncompleteData;
    case NoStartTime;
    case FutureStartTime;
    case UploadedTooLate;
    case UnknownEvent;
    case InvalidPlayers;

    /**
     * Returns the reason to show to the user
     */
    public function label(): string
    {
        return match ($this) {
            self::NotAutomated => Yii::t('app-battle', 'Only battles uploaded automatically are used.'),
            self::IncompleteData => Yii::t('app-battle', 'Some required data, such as the mode, is missing.'),
            self::NoStartTime => Yii::t('app-battle', 'The battle start time is unknown.'),
            self::FutureStartTime => Yii::t('app-battle', 'The battle start time is later than the upload time.'),
            self::UploadedTooLate => Yii::t('app-battle', 'The battle was uploaded too long after it was played.'),
            self::UnknownEvent => Yii::t('app-battle', 'The challenge could not be identified.'),
            self::InvalidPlayers => Yii::t('app-battle', 'The player data is missing or incomplete.'),
        };
    }
}
