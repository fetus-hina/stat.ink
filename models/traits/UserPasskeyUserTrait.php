<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\Behavior;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\WebAuthnHelper;
use app\models\UserPasskeyUser;
use yii\db\IntegrityException;

/**
 * Implements what gii does not generate for UserPasskeyUser
 */
#[InjectTo([UserPasskeyUser::class])]
#[Behavior(TimestampBehavior::class)]
trait UserPasskeyUserTrait
{
    /**
     * Returns the WebAuthn user entity of the user, creating it if it does not exist yet
     *
     * Do not call this inside a transaction; a conflicting insert aborts it on PostgreSQL.
     */
    public static function findOrCreate(int $userId): ?self
    {
        $model = self::findOne(['user_id' => $userId]);
        if ($model !== null) {
            return $model;
        }

        $model = Yii::createObject([
            'class' => self::class,
            'user_id' => $userId,
            'user_handle' => WebAuthnHelper::generateUserHandleBase64(),
        ]);
        try {
            if ($model->save()) {
                return $model;
            }
        } catch (IntegrityException $e) {
            Yii::info($e->getMessage(), __METHOD__);
        }

        // A concurrent request may have created it in the meantime
        return self::findOne(['user_id' => $userId]);
    }
}
