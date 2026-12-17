<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattlePlayer2JsonTrait;
use app\models\traits\BattlePlayer2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_player2".
 *
 * @property int $id
 * @property int $battle_id
 * @property bool $is_my_team
 * @property bool $is_me
 * @property int|null $weapon_id
 * @property int|null $level
 * @property int|null $rank_in_team
 * @property int|null $kill
 * @property int|null $death
 * @property int|null $point
 * @property int|null $my_kill
 * @property int|null $kill_or_assist
 * @property int|null $special
 * @property int|null $rank_id
 * @property string|null $name
 * @property int|null $gender_id
 * @property int|null $fest_title_id
 * @property string|null $splatnet_id
 * @property int|null $star_rank
 * @property bool|null $top_500
 * @property int|null $species_id
 *
 * @property Battle2 $battle
 * @property FestTitle|null $festTitle
 * @property Gender|null $gender
 * @property Rank2|null $rank
 * @property Species2|null $species
 * @property Weapon2|null $weapon
 */
final class BattlePlayer2 extends ActiveRecord
{
    use BattlePlayer2JsonTrait;
    use BattlePlayer2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_player2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['weapon_id', 'level', 'rank_in_team', 'kill', 'death', 'point', 'my_kill', 'kill_or_assist', 'special', 'rank_id', 'name', 'gender_id', 'fest_title_id', 'splatnet_id', 'star_rank', 'top_500', 'species_id'], 'default', 'value' => null],
            [['battle_id', 'is_my_team', 'is_me'], 'required'],
            [['battle_id', 'weapon_id', 'level', 'rank_in_team', 'kill', 'death', 'point', 'my_kill', 'kill_or_assist', 'special', 'rank_id', 'gender_id', 'fest_title_id', 'star_rank', 'species_id'], 'default', 'value' => null],
            [['battle_id', 'weapon_id', 'level', 'rank_in_team', 'kill', 'death', 'point', 'my_kill', 'kill_or_assist', 'special', 'rank_id', 'gender_id', 'fest_title_id', 'star_rank', 'species_id'], 'integer'],
            [['is_my_team', 'is_me', 'top_500'], 'boolean'],
            [['name'], 'string', 'max' => 10],
            [['splatnet_id'], 'string', 'max' => 16],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle2::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['fest_title_id'], 'exist', 'skipOnError' => true, 'targetClass' => FestTitle::class, 'targetAttribute' => ['fest_title_id' => 'id']],
            [['gender_id'], 'exist', 'skipOnError' => true, 'targetClass' => Gender::class, 'targetAttribute' => ['gender_id' => 'id']],
            [['rank_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rank2::class, 'targetAttribute' => ['rank_id' => 'id']],
            [['species_id'], 'exist', 'skipOnError' => true, 'targetClass' => Species2::class, 'targetAttribute' => ['species_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon2::class, 'targetAttribute' => ['weapon_id' => 'id']],
            ...$this->rangeRules(),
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
            'level' => 'Level',
            'rank_in_team' => 'Rank In Team',
            'kill' => 'Kill',
            'death' => 'Death',
            'point' => 'Point',
            'my_kill' => 'My Kill',
            'kill_or_assist' => 'Kill Or Assist',
            'special' => 'Special',
            'rank_id' => 'Rank ID',
            'name' => 'Name',
            'gender_id' => 'Gender ID',
            'fest_title_id' => 'Fest Title ID',
            'splatnet_id' => 'Splatnet ID',
            'star_rank' => 'Star Rank',
            'top_500' => 'Top 500',
            'species_id' => 'Species ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<FestTitle>
     */
    public function getFestTitle(): ActiveQuery
    {
        return $this->hasOne(FestTitle::class, ['id' => 'fest_title_id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
    }

    /**
     * @return ActiveQuery<Rank2>
     */
    public function getRank(): ActiveQuery
    {
        return $this->hasOne(Rank2::class, ['id' => 'rank_id']);
    }

    /**
     * @return ActiveQuery<Species2>
     */
    public function getSpecies(): ActiveQuery
    {
        return $this->hasOne(Species2::class, ['id' => 'species_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }
}
