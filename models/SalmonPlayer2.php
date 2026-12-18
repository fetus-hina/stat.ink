<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonPlayer2JsonTrait;
use app\models\traits\SalmonPlayer2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_player2".
 *
 * @property int $id
 * @property int $work_id
 * @property bool $is_me
 * @property string|null $splatnet_id
 * @property string|null $name
 * @property int|null $special_id
 * @property int|null $rescue
 * @property int|null $death
 * @property int|null $golden_egg_delivered
 * @property int|null $power_egg_collected
 * @property int|null $species_id
 * @property int|null $gender_id
 *
 * @property SalmonBoss2[] $bosses
 * @property Gender|null $gender
 * @property SalmonPlayerBossKill2[] $salmonPlayerBossKill2s
 * @property SalmonPlayerSpecialUse2[] $salmonPlayerSpecialUse2s
 * @property SalmonPlayerWeapon2[] $salmonPlayerWeapon2s
 * @property SalmonSpecial2|null $special
 * @property Species2|null $species
 * @property Salmon2 $work
 */
final class SalmonPlayer2 extends ActiveRecord
{
    use SalmonPlayer2JsonTrait;
    use SalmonPlayer2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_player2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet_id', 'name', 'special_id', 'rescue', 'death', 'golden_egg_delivered', 'power_egg_collected', 'species_id', 'gender_id'], 'default', 'value' => null],
            [['work_id', 'is_me'], 'required'],
            [['work_id', 'special_id', 'rescue', 'death', 'golden_egg_delivered', 'power_egg_collected', 'species_id', 'gender_id'], 'default', 'value' => null],
            [['work_id', 'special_id', 'rescue', 'death', 'golden_egg_delivered', 'power_egg_collected', 'species_id', 'gender_id'], 'integer'],
            [['is_me'], 'boolean'],
            [['splatnet_id'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 10],
            [['gender_id'], 'exist', 'skipOnError' => true, 'targetClass' => Gender::class, 'targetAttribute' => ['gender_id' => 'id']],
            [['work_id'], 'exist', 'skipOnError' => true, 'targetClass' => Salmon2::class, 'targetAttribute' => ['work_id' => 'id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSpecial2::class, 'targetAttribute' => ['special_id' => 'id']],
            [['species_id'], 'exist', 'skipOnError' => true, 'targetClass' => Species2::class, 'targetAttribute' => ['species_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'work_id' => 'Work ID',
            'is_me' => 'Is Me',
            'splatnet_id' => 'Splatnet ID',
            'name' => 'Name',
            'special_id' => 'Special ID',
            'rescue' => 'Rescue',
            'death' => 'Death',
            'golden_egg_delivered' => 'Golden Egg Delivered',
            'power_egg_collected' => 'Power Egg Collected',
            'species_id' => 'Species ID',
            'gender_id' => 'Gender ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonBoss2>
     */
    public function getBosses(): ActiveQuery
    {
        return $this->hasMany(SalmonBoss2::class, ['id' => 'boss_id'])->viaTable('salmon_player_boss_kill2', ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayerBossKill2>
     */
    public function getSalmonPlayerBossKill2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerBossKill2::class, ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayerSpecialUse2>
     */
    public function getSalmonPlayerSpecialUse2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerSpecialUse2::class, ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayerWeapon2>
     */
    public function getSalmonPlayerWeapon2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayerWeapon2::class, ['player_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSpecial2>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(SalmonSpecial2::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<Species2>
     */
    public function getSpecies(): ActiveQuery
    {
        return $this->hasOne(Species2::class, ['id' => 'species_id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getWork(): ActiveQuery
    {
        return $this->hasOne(Salmon2::class, ['id' => 'work_id']);
    }
}
