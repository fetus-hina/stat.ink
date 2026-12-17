<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\HttpUserAgentTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "http_user_agent".
 *
 * @property int $id
 * @property string $user_agent
 *
 * @property UserLoginHistory[] $userLoginHistories
 */
final class HttpUserAgent extends ActiveRecord
{
    use HttpUserAgentTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'http_user_agent';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_agent'], 'required'],
            [['user_agent'], 'string'],
            [['user_agent'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'user_agent' => 'User Agent',
        ];
    }

    /**
     * @return ActiveQuery<UserLoginHistory>
     */
    public function getUserLoginHistories(): ActiveQuery
    {
        return $this->hasMany(UserLoginHistory::class, ['user_agent_id' => 'id']);
    }
}
