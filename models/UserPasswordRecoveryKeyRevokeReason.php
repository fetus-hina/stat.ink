<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "user_password_recovery_key_revoke_reason".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property UserPasswordRecoveryKey[] $userPasswordRecoveryKeys
 */
final class UserPasswordRecoveryKeyRevokeReason extends ActiveRecord
{
    public const int REASON_USER_REQUEST = 1;
    public const int REASON_PASSWORD_CHANGED = 2;
    public const int REASON_SET_REGENERATED = 3;

    #[Override]
    public static function tableName(): string
    {
        return 'user_password_recovery_key_revoke_reason';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'key', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
            [['id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<UserPasswordRecoveryKey>
     */
    public function getUserPasswordRecoveryKeys(): ActiveQuery
    {
        return $this->hasMany(UserPasswordRecoveryKey::class, ['revoked_reason' => 'id']);
    }
}
