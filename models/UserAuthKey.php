<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateInterval;
use DateTimeInterface;
use Override;
use SensitiveParameter;
use Yii;
use app\components\behaviors\TimestampBehavior;
use app\components\behaviors\UserAuthKeyBehavior;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\db\Now;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function password_verify;
use function sprintf;

/**
 * This is the model class for table "user_auth_key".
 *
 * @property int $id
 * @property int $user_id
 * @property string $auth_key_hint
 * @property string $auth_key_hash
 * @property string $expires_at
 * @property string $created_at
 * @property string $updated_at
 *
 * @property User $user
 */
class UserAuthKey extends ActiveRecord
{
    public const int VALID_PERIOD = 30 * 86400;

    public ?string $auth_key_raw = null;

    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()
            ->andWhere(['>=', 'expires_at', new Now()]);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'user_auth_key';
    }

    public static function raw2hint(string $authKey): string
    {
        return UserAuthKeyBehavior::raw2hint($authKey);
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            UserAuthKeyBehavior::class,
            [
                'class' => AttributeBehavior::class,
                'attributes' => [
                    self::EVENT_BEFORE_VALIDATE => 'expires_at',
                ],
                'value' => static fn ($event): string => DateTimeHelper::now()
                        ->add(new DateInterval(sprintf('PT%dS', static::VALID_PERIOD)))
                        ->format(DateTimeInterface::ATOM),
            ],
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id'], 'required'],
            [['user_id'], 'default', 'value' => null],
            [['user_id'], 'integer'],
            [['expires_at', 'created_at', 'updated_at'], 'safe'],
            [['auth_key_hint'], 'string', 'max' => 8],
            [['auth_key_hash'], 'string', 'max' => 255],
            [['user_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['user_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'auth_key_hint' => 'Auth Key Hint',
            'auth_key_hash' => 'Auth Key Hash',
            'expires_at' => 'Expires At',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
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

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
