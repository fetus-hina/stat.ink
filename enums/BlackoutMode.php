<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

use Yii;

/**
 * Whose names a user blacks out; the values are stored in user.blackout and user.blackout_list
 */
enum BlackoutMode: string
{
    case No = 'no';
    case NotPrivate = 'not-private';
    case NotFriend = 'not-friend';
    case Always = 'always';

    /**
     * Returns the name of the setting for the result images (user.blackout)
     */
    public function imageLabel(): string
    {
        return match ($this) {
            self::No => Yii::t('app-user', 'No black out'),
            self::NotPrivate => Yii::t('app-user', 'Black out except private battle'),
            self::NotFriend => Yii::t(
                'app-user',
                'Black out except private battle and teammate on squad battle (tri or quad)',
            ),
            self::Always => Yii::t('app-user', 'Black out other players'),
        };
    }

    /**
     * Returns the name of the setting for the details of Splatoon 2 battles (user.blackout_list)
     */
    public function listLabel(): string
    {
        return $this === self::NotFriend
            ? Yii::t('app-user', 'Black out except private battle and teammate on league battle (4 players)')
            : $this->imageLabel();
    }
}
