<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\UserPasskeyCredentialTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ArrayExpression;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "user_passkey".
 *
 * @property int $id
 * @property int $user_id
 * @property string $credential_id
 * @property string $public_key
 * @property int $sign_count
 * @property string $aaguid
 * @property string $attestation_format
 * @property-read ArrayExpression $transports
 * @property-write array<mixed>|ExpressionInterface $transports
 * @property bool $backup_eligible
 * @property bool $backup_state
 * @property string $nickname
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 * @property-read string|null $last_used_at
 * @property-write string|ExpressionInterface|null $last_used_at
 * @property string $cose_key
 * @property int $algorithm_id
 * @property int|null $key_bits
 *
 * @property CoseAlgorithm $algorithm
 * @property UserPasskeyUser $user
 */
final class UserPasskey extends ActiveRecord
{
    use UserPasskeyCredentialTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'user_passkey';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['last_used_at', 'key_bits'], 'default', 'value' => null],
            [['sign_count', 'backup_eligible', 'backup_state'], 'default', 'value' => 0],
            [['user_id', 'credential_id', 'public_key', 'aaguid', 'attestation_format', 'nickname', 'cose_key', 'algorithm_id'], 'required'],
            [['user_id', 'sign_count', 'algorithm_id', 'key_bits'], 'default', 'value' => null],
            [['user_id', 'sign_count', 'algorithm_id', 'key_bits'], 'integer'],
            [['public_key', 'aaguid', 'cose_key'], 'string'],
            [['transports', 'created_at', 'updated_at', 'last_used_at'], 'safe'],
            [['backup_eligible', 'backup_state'], 'boolean'],
            [['credential_id'], 'string', 'max' => 1400],
            [['attestation_format'], 'string', 'max' => 32],
            [['nickname'], 'string', 'max' => 64],
            [['credential_id'], 'unique'],
            [['algorithm_id'], 'exist', 'skipOnError' => true, 'targetClass' => CoseAlgorithm::class, 'targetAttribute' => ['algorithm_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => UserPasskeyUser::class, 'targetAttribute' => ['user_id' => 'user_id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'credential_id' => 'Credential ID',
            'public_key' => 'Public Key',
            'sign_count' => 'Sign Count',
            'aaguid' => 'Aaguid',
            'attestation_format' => 'Attestation Format',
            'transports' => 'Transports',
            'backup_eligible' => 'Backup Eligible',
            'backup_state' => 'Backup State',
            'nickname' => 'Nickname',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'last_used_at' => 'Last Used At',
            'cose_key' => 'Cose Key',
            'algorithm_id' => 'Algorithm ID',
            'key_bits' => 'Key Bits',
        ];
    }

    /**
     * @return ActiveQuery<CoseAlgorithm>
     */
    public function getAlgorithm(): ActiveQuery
    {
        return $this->hasOne(CoseAlgorithm::class, ['id' => 'algorithm_id']);
    }

    /**
     * @return ActiveQuery<UserPasskeyUser>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(UserPasskeyUser::class, ['user_id' => 'user_id']);
    }
}
