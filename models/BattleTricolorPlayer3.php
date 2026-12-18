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
 * This is the model class for table "battle_tricolor_player3".
 *
 * @property int $id
 * @property int $battle_id
 * @property int $team
 * @property bool $is_me
 * @property int|null $rank_in_team
 * @property string|null $name
 * @property int|null $weapon_id
 * @property int|null $inked
 * @property int|null $kill
 * @property int|null $assist
 * @property int|null $kill_or_assist
 * @property int|null $death
 * @property int|null $special
 * @property int|null $signal
 * @property bool|null $is_disconnected
 * @property int|null $splashtag_title_id
 * @property string|null $number
 * @property int|null $headgear_id
 * @property int|null $clothing_id
 * @property int|null $shoes_id
 * @property bool|null $is_crowned
 * @property int|null $species_id
 * @property int|null $crown_id
 *
 * @property Ability3[] $abilities
 * @property Battle3 $battle
 * @property BattleTricolorPlayerGearPower3[] $battleTricolorPlayerGearPower3s
 * @property GearConfiguration3|null $clothing
 * @property Crown3|null $crown
 * @property GearConfiguration3|null $headgear
 * @property GearConfiguration3|null $shoes
 * @property Species3|null $species
 * @property SplashtagTitle3|null $splashtagTitle
 * @property Weapon3|null $weapon
 */
final class BattleTricolorPlayer3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle_tricolor_player3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rank_in_team', 'name', 'weapon_id', 'inked', 'kill', 'assist', 'kill_or_assist', 'death', 'special', 'signal', 'is_disconnected', 'splashtag_title_id', 'number', 'headgear_id', 'clothing_id', 'shoes_id', 'is_crowned', 'species_id', 'crown_id'], 'default', 'value' => null],
            [['battle_id', 'team', 'is_me'], 'required'],
            [['battle_id', 'team', 'rank_in_team', 'weapon_id', 'inked', 'kill', 'assist', 'kill_or_assist', 'death', 'special', 'signal', 'splashtag_title_id', 'headgear_id', 'clothing_id', 'shoes_id', 'species_id', 'crown_id'], 'default', 'value' => null],
            [['battle_id', 'team', 'rank_in_team', 'weapon_id', 'inked', 'kill', 'assist', 'kill_or_assist', 'death', 'special', 'signal', 'splashtag_title_id', 'headgear_id', 'clothing_id', 'shoes_id', 'species_id', 'crown_id'], 'integer'],
            [['is_me', 'is_disconnected', 'is_crowned'], 'boolean'],
            [['name'], 'string', 'max' => 10],
            [['number'], 'string', 'max' => 32],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle3::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['crown_id'], 'exist', 'skipOnError' => true, 'targetClass' => Crown3::class, 'targetAttribute' => ['crown_id' => 'id']],
            [['headgear_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration3::class, 'targetAttribute' => ['headgear_id' => 'id']],
            [['clothing_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration3::class, 'targetAttribute' => ['clothing_id' => 'id']],
            [['shoes_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration3::class, 'targetAttribute' => ['shoes_id' => 'id']],
            [['species_id'], 'exist', 'skipOnError' => true, 'targetClass' => Species3::class, 'targetAttribute' => ['species_id' => 'id']],
            [['splashtag_title_id'], 'exist', 'skipOnError' => true, 'targetClass' => SplashtagTitle3::class, 'targetAttribute' => ['splashtag_title_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'battle_id' => 'Battle ID',
            'team' => 'Team',
            'is_me' => 'Is Me',
            'rank_in_team' => 'Rank In Team',
            'name' => 'Name',
            'weapon_id' => 'Weapon ID',
            'inked' => 'Inked',
            'kill' => 'Kill',
            'assist' => 'Assist',
            'kill_or_assist' => 'Kill Or Assist',
            'death' => 'Death',
            'special' => 'Special',
            'signal' => 'Signal',
            'is_disconnected' => 'Is Disconnected',
            'splashtag_title_id' => 'Splashtag Title ID',
            'number' => 'Number',
            'headgear_id' => 'Headgear ID',
            'clothing_id' => 'Clothing ID',
            'shoes_id' => 'Shoes ID',
            'is_crowned' => 'Is Crowned',
            'species_id' => 'Species ID',
            'crown_id' => 'Crown ID',
        ];
    }

    /**
     * @return ActiveQuery<Ability3>
     */
    public function getAbilities(): ActiveQuery
    {
        return $this->hasMany(Ability3::class, ['id' => 'ability_id'])->viaTable('battle_tricolor_player_gear_power3', ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle3::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<BattleTricolorPlayerGearPower3>
     */
    public function getBattleTricolorPlayerGearPower3s(): ActiveQuery
    {
        return $this->hasMany(BattleTricolorPlayerGearPower3::class, ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration3>
     */
    public function getClothing(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration3::class, ['id' => 'clothing_id']);
    }

    /**
     * @return ActiveQuery<Crown3>
     */
    public function getCrown(): ActiveQuery
    {
        return $this->hasOne(Crown3::class, ['id' => 'crown_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration3>
     */
    public function getHeadgear(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration3::class, ['id' => 'headgear_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration3>
     */
    public function getShoes(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration3::class, ['id' => 'shoes_id']);
    }

    /**
     * @return ActiveQuery<Species3>
     */
    public function getSpecies(): ActiveQuery
    {
        return $this->hasOne(Species3::class, ['id' => 'species_id']);
    }

    /**
     * @return ActiveQuery<SplashtagTitle3>
     */
    public function getSplashtagTitle(): ActiveQuery
    {
        return $this->hasOne(SplashtagTitle3::class, ['id' => 'splashtag_title_id']);
    }

    /**
     * @return ActiveQuery<Weapon3>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon3::class, ['id' => 'weapon_id']);
    }
}
