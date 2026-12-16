<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_weapon3_kill_or_assist_per_version".
 *
 * @property int $version_id
 * @property int $lobby_id
 * @property int $rule_id
 * @property int $weapon_id
 * @property int $kill_or_assist
 * @property int $battles
 * @property int $wins
 *
 * @property Lobby3 $lobby
 * @property Rule3 $rule
 * @property SplatoonVersion3 $version
 * @property Weapon3 $weapon
 */
final class StatWeapon3KillOrAssistPerVersion extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon3_kill_or_assist_per_version';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['version_id', 'lobby_id', 'rule_id', 'weapon_id', 'kill_or_assist', 'battles', 'wins'], 'required'],
            [['version_id', 'lobby_id', 'rule_id', 'weapon_id', 'kill_or_assist', 'battles', 'wins'], 'default', 'value' => null],
            [['version_id', 'lobby_id', 'rule_id', 'weapon_id', 'kill_or_assist', 'battles', 'wins'], 'integer'],
            [['version_id', 'lobby_id', 'rule_id', 'weapon_id', 'kill_or_assist'], 'unique', 'targetAttribute' => ['version_id', 'lobby_id', 'rule_id', 'weapon_id', 'kill_or_assist']],
            [['lobby_id'], 'exist', 'skipOnError' => true, 'targetClass' => Lobby3::class, 'targetAttribute' => ['lobby_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['version_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplatoonVersion3::class, 'targetAttribute' => ['version_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'version_id' => 'Version ID',
            'lobby_id' => 'Lobby ID',
            'rule_id' => 'Rule ID',
            'weapon_id' => 'Weapon ID',
            'kill_or_assist' => 'Kill Or Assist',
            'battles' => 'Battles',
            'wins' => 'Wins',
        ];
    }

    /**
     * @return ActiveQuery<Lobby3>
     */
    public function getLobby(): ActiveQuery
    {
        return $this->hasOne(Lobby3::class, ['id' => 'lobby_id']);
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule3::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<SplatoonVersion3>
     */
    public function getVersion(): ActiveQuery
    {
        return $this->hasOne(SplatoonVersion3::class, ['id' => 'version_id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon3::class, ['id' => 'weapon_id']);
    }
}
