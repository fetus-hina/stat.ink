<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use SensitiveParameter;
use Yii;
use app\attributes\Behavior;
use app\attributes\CustomQuery;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\behaviors\UserAuthKeyBehavior;
use app\models\UserAuthKey;
use app\models\query\UserAuthKeyQuery;

use function password_verify;

/**
 * Implements what gii does not generate for UserAuthKey
 *
 * find() returns the expired keys as well, until CleanupController deletes them. A query that checks a key, to
 * authenticate a user for example, must call valid() of UserAuthKeyQuery, or an expired key restores the session.
 */
#[InjectTo([UserAuthKey::class])]
#[CustomQuery(UserAuthKeyQuery::class)]
#[Behavior(TimestampBehavior::class)]
#[Behavior(UserAuthKeyBehavior::class)]
trait UserAuthKeyTrait
{
    public const int VALID_PERIOD = 30 * 86400;

    /**
     * The key issued by UserAuthKeyBehavior, which is not saved
     */
    public ?string $auth_key_raw = null;

    public static function raw2hint(string $authKey): string
    {
        return UserAuthKeyBehavior::raw2hint($authKey);
    }

    public function validateHash(#[SensitiveParameter] string $rawKey): bool
    {
        // Do not use the hash as the profiling token, so that it is not logged
        $profileToken = "user_auth_key #{$this->id}";
        Yii::beginProfile($profileToken, __METHOD__);
        $result = !!password_verify($rawKey, $this->auth_key_hash);
        Yii::endProfile($profileToken, __METHOD__);
        return $result;
    }
}
