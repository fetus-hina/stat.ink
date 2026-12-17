<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\LoginLinkTrait;
use app\models\traits\LoginWithTwitterTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "login_with_twitter".
 *
 * @property int $user_id
 * @property int $twitter_id
 * @property string $screen_name
 * @property string $name
 *
 * @property User $user
 */
final class LoginWithTwitter extends ActiveRecord implements OAuth2LoginLinkInterface
{
    use LoginLinkTrait;
    use LoginWithTwitterTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'login_with_twitter';
    }

    #[Override]
    public function rules(): array
    {
        return [
            ...$this->normalizeRules(),
            [['user_id', 'twitter_id', 'screen_name', 'name'], 'required'],
            [['user_id', 'twitter_id'], 'default', 'value' => null],
            [['user_id', 'twitter_id'], 'integer'],
            [['screen_name'], 'string', 'max' => 15],
            [['name'], 'string', 'max' => 32],
            [['twitter_id'], 'unique'],
            [['user_id'], 'unique'],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ...$this->formatRules(),
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'twitter_id' => 'Twitter ID',
            'screen_name' => 'Screen Name',
            'name' => 'Name',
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
