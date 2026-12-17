<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattlePlayerJsonTrait;
use app\models\traits\BattlePlayerTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_player".
 *
 * @property int $id
 * @property int $battle_id
 * @property bool $is_my_team
 * @property bool $is_me
 * @property int|null $weapon_id
 * @property int|null $rank_id
 * @property int|null $level
 * @property int|null $rank_in_team
 * @property int|null $kill
 * @property int|null $death
 * @property int|null $point
 * @property int|null $my_kill
 *
 * @property Battle $battle
 * @property Rank|null $rank
 * @property Weapon|null $weapon
 */
final class BattlePlayer extends ActiveRecord
{
    use BattlePlayerJsonTrait;
    use BattlePlayerTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_player';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['weapon_id', 'rank_id', 'level', 'rank_in_team', 'kill', 'death', 'point', 'my_kill'], 'default', 'value' => null],
            [['battle_id', 'is_my_team', 'is_me'], 'required'],
            [['battle_id', 'weapon_id', 'rank_id', 'level', 'rank_in_team', 'kill', 'death', 'point', 'my_kill'], 'default', 'value' => null],
            [['battle_id', 'weapon_id', 'rank_id', 'level', 'rank_in_team', 'kill', 'death', 'point', 'my_kill'], 'integer'],
            [['is_my_team', 'is_me'], 'boolean'],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['rank_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank::class, 'targetAttribute' => ['rank_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'battle_id' => 'Battle ID',
            'is_my_team' => 'Is My Team',
            'is_me' => 'Is Me',
            'weapon_id' => 'Weapon ID',
            'rank_id' => 'Rank ID',
            'level' => 'Level',
            'rank_in_team' => 'Rank In Team',
            'kill' => 'Kill',
            'death' => 'Death',
            'point' => 'Point',
            'my_kill' => 'My Kill',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<Rank>
     */
    public function getRank(): ActiveQuery
    {
        return $this->hasOne(Rank::class, ['id' => 'rank_id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id']);
    }
}
