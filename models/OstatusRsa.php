<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\TimestampBehavior;
use app\models\traits\OstatusRsaTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "ostatus_rsa".
 *
 * @property int $user_id
 * @property int $bits
 * @property string $privkey
 * @property string $pubkey
 * @property string $modulus
 * @property string $exponent
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property User $user
 */
final class OstatusRsa extends ActiveRecord
{
    use OstatusRsaTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'ostatus_rsa';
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
            [['bits', 'privkey', 'pubkey', 'modulus', 'exponent'], 'required'],
            [['bits'], 'default', 'value' => null],
            [['bits'], 'integer'],
            [['privkey', 'pubkey', 'modulus'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['exponent'], 'string', 'max' => 8],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'bits' => 'Bits',
            'privkey' => 'Privkey',
            'pubkey' => 'Pubkey',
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
