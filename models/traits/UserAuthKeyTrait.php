<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use SensitiveParameter;
use Yii;
use app\attributes\Behavior;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\behaviors\UserAuthKeyBehavior;
use app\components\helpers\db\Now;
use app\models\UserAuthKey;
use yii\db\ActiveQuery;

use function password_verify;

/**
 * Implements what gii does not generate for UserAuthKey
 */
#[InjectTo([UserAuthKey::class])]
#[Behavior(TimestampBehavior::class)]
#[Behavior(UserAuthKeyBehavior::class)]
trait UserAuthKeyTrait
{
    public const int VALID_PERIOD = 30 * 86400;

    /**
     * The key issued by UserAuthKeyBehavior, which is not saved
     */
    public ?string $auth_key_raw = null;

    /**
     * Finds the keys that have not expired
     */
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()
            ->andWhere(['>=', 'expires_at', new Now()]);
    }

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
