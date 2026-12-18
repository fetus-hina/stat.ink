<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\behaviors\ClientHintBehavior;
use app\components\behaviors\RemoteAddrBehavior;
use app\components\behaviors\RemoteHostBehavior;
use app\components\behaviors\RemotePortBehavior;
use app\components\behaviors\TimestampBehavior;
use app\components\behaviors\UserAgentBehavior;
use app\models\query\UserLoginHistoryQuery;
use app\models\traits\UserLoginHistoryTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "user_login_history".
 *
 * @property int $id
 * @property int $user_id
 * @property int $method_id
 * @property string $remote_addr
 * @property int $remote_port
 * @property string|null $remote_host
 * @property int|null $user_agent_id
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 * @property int|null $client_hint_id
 *
 * @property HttpClientHint|null $clientHint
 * @property LoginMethod $method
 * @property User $user
 * @property HttpUserAgent|null $userAgent
 */
final class UserLoginHistory extends ActiveRecord
{
    use UserLoginHistoryTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'user_login_history';
    }

    #[Override]
    public function behaviors(): array
    {
        return [
            ClientHintBehavior::class,
            RemoteAddrBehavior::class,
            RemoteHostBehavior::class,
            RemotePortBehavior::class,
            TimestampBehavior::class,
            UserAgentBehavior::class,
        ];
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'method_id'], 'required'],
            [['user_id', 'method_id', 'remote_port', 'user_agent_id', 'client_hint_id'], 'default', 'value' => null],
            [['user_id', 'method_id', 'remote_port', 'user_agent_id', 'client_hint_id'], 'integer'],
            [['remote_addr'], 'string'],
            [['created_at', 'updated_at'], 'safe'],
            [['remote_host'], 'string', 'max' => 255],
            [['client_hint_id'], 'exist', 'skipOnError' => true, 'targetClass' => HttpClientHint::class, 'targetAttribute' => ['client_hint_id' => 'id']],
            [['user_agent_id'], 'exist', 'skipOnError' => true, 'targetClass' => HttpUserAgent::class, 'targetAttribute' => ['user_agent_id' => 'id']],
            [['method_id'], 'exist', 'skipOnError' => true, 'targetClass' => LoginMethod::class, 'targetAttribute' => ['method_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'method_id' => 'Method ID',
            'remote_addr' => 'Remote Addr',
            'remote_port' => 'Remote Port',
            'remote_host' => 'Remote Host',
            'user_agent_id' => 'User Agent ID',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
            'client_hint_id' => 'Client Hint ID',
        ];
    }

    /**
     * @return ActiveQuery<HttpClientHint>
     */
    public function getClientHint(): ActiveQuery
    {
        return $this->hasOne(HttpClientHint::class, ['id' => 'client_hint_id']);
    }

    /**
     * @return ActiveQuery<LoginMethod>
     */
    public function getMethod(): ActiveQuery
    {
        return $this->hasOne(LoginMethod::class, ['id' => 'method_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return ActiveQuery<HttpUserAgent>
     */
    public function getUserAgent(): ActiveQuery
    {
        return $this->hasOne(HttpUserAgent::class, ['id' => 'user_agent_id']);
    }

    #[Override]
    public static function find(): UserLoginHistoryQuery
    {
        return new UserLoginHistoryQuery(self::class);
    }
}
