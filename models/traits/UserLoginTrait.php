<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\components\helpers\UserNotifier;
use app\models\User;
use app\models\UserLoginHistory;
use app\models\query\UserLoginHistoryQuery;
use yii\db\ActiveQuery;

use const SORT_DESC;

/**
 * Notifies the users of their sign-ins and lists them
 *
 * @property-read UserLoginHistory[] $loginHistories
 */
#[InjectTo([User::class])]
trait UserLoginTrait
{
    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getLoginHistories(): ActiveQuery
    {
        return TypeHelper::instanceOf(
            $this->hasMany(UserLoginHistory::class, ['user_id' => 'id']),
            UserLoginHistoryQuery::class,
        )
            ->withMaskedRemoteAddr()
            ->orderBy(['id' => SORT_DESC]);
    }

    public static function onLogin(self $user, int $loginMethod): void
    {
        UserNotifier::loggedIn($user, $loginMethod);
    }
}
