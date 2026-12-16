<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "ostatus_rsa".
 *
 * @property int $user_id
 * @property int $bits
 * @property string $privkey
 * @property string $pubkey
 * @property string $modulus
 * @property string $exponent
 * @property string $created_at
 * @property string $updated_at
 *
 * @property User $user
 */
final class OstatusRsa extends ActiveRecord
{
    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
        ];
    }

    #[Override]
    public static function tableName(): string
    {
        return 'ostatus_rsa';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'bits', 'privkey', 'pubkey', 'modulus', 'exponent'], 'required'],
            [['user_id', 'bits'], 'integer'],
            [['privkey', 'pubkey', 'modulus', 'exponent'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['user_id'], 'exist', 'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'bits' => 'Bits',
            'privkey' => 'Private Key',
            'pubkey' => 'Public Key',
            'modulus' => 'Modulus',
            'exponent' => 'Exponent',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
