<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "tricolor_role3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Battle3[] $battle3s
 * @property Battle3[] $battle3s0
 * @property Battle3[] $battle3s1
 * @property UserBadge3Tricolor[] $userBadge3Tricolors
 * @property User[] $users
 */
final class TricolorRole3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'tricolor_role3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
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
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['our_team_role_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s0(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['their_team_role_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s1(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['third_team_role_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3Tricolor>
     */
    public function getUserBadge3Tricolors(): ActiveQuery
    {
        return $this->hasMany(UserBadge3Tricolor::class, ['role_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_badge3_tricolor', ['role_id' => 'id']);
    }
}
