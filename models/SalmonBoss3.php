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
 * This is the model class for table "salmon_boss3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property bool $has_badge
 * @property int $rank
 *
 * @property Salmon3[] $salmon
 * @property SalmonBoss3Alias[] $salmonBoss3Aliases
 * @property SalmonBossAppearance3[] $salmonBossAppearance3s
 * @property UserBadge3BossSalmonid[] $userBadge3BossSalmons
 * @property User[] $users
 */
final class SalmonBoss3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_boss3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'has_badge', 'rank'], 'required'],
            [['has_badge'], 'boolean'],
            [['rank'], 'default', 'value' => null],
            [['rank'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
            [['rank'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'has_badge' => 'Has Badge',
            'rank' => 'Rank',
        ];
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['id' => 'salmon_id'])->viaTable('salmon_boss_appearance3', ['boss_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonBoss3Alias>
     */
    public function getSalmonBoss3Aliases(): ActiveQuery
    {
        return $this->hasMany(SalmonBoss3Alias::class, ['salmonid_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonBossAppearance3>
     */
    public function getSalmonBossAppearance3s(): ActiveQuery
    {
        return $this->hasMany(SalmonBossAppearance3::class, ['boss_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserBadge3BossSalmonid>
     */
    public function getUserBadge3BossSalmons(): ActiveQuery
    {
        return $this->hasMany(UserBadge3BossSalmonid::class, ['boss_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['id' => 'user_id'])->viaTable('user_badge3_boss_salmonid', ['boss_id' => 'id']);
    }
}
