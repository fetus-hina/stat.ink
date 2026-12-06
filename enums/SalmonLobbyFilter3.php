<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

/**
 * The kind of Salmon Run 3 jobs that the filter selects; the values are those of the filter form
 *
 * The cases are in the order of the options of the filter. No value (an empty one) selects every job.
 */
enum SalmonLobbyFilter3: string
{
    case NotPrivate = '!private';
    case Normal = 'normal';
    case BigRun = 'bigrun';
    case EggstraWork = 'eggstra';
    case Private = 'private';

    /**
     * Returns the option of the filter
     */
    public function label(): string
    {
        return match ($this) {
            self::NotPrivate => Yii::t('app-lobby3', 'Except Private'),
            self::Normal => Yii::t('app-salmon3', 'Normal Job'),
            self::BigRun => Yii::t('app-salmon3', 'Big Run'),
            self::EggstraWork => Yii::t('app-salmon3', 'Eggstra Work'),
            self::Private => Yii::t('app-salmon3', 'Private Job'),
        };
    }
}
