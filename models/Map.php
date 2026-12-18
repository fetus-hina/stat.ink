<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\MapJsonTrait;
use app\models\traits\MapTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "map".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $area
 * @property-read string|null $release_at
 * @property-write string|ExpressionInterface|null $release_at
 * @property string $short_name
 *
 * @property Battle[] $battles
 * @property Knockout[] $knockouts
 * @property PeriodMap[] $periodMaps
 * @property Rule[] $rules
 * @property SplapiMap[] $splapiMaps
 * @property SplatfestMap[] $splatfestMaps
 * @property StatWeaponKdWinRate[] $statWeaponKdWinRates
 * @property StatWeaponMapTrend[] $statWeaponMapTrends
 */
final class Map extends ActiveRecord
{
    use MapJsonTrait;
    use MapTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'map';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['area', 'release_at'], 'default', 'value' => null],
            [['key', 'name', 'short_name'], 'required'],
            [['area'], 'default', 'value' => null],
            [['area'], 'integer'],
            [['release_at'], 'safe'],
            [['key', 'short_name'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'area' => 'Area',
            'release_at' => 'Release At',
            'short_name' => 'Short Name',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout>
     */
    public function getKnockouts(): ActiveQuery
    {
        return $this->hasMany(Knockout::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<PeriodMap>
     */
    public function getPeriodMaps(): ActiveQuery
    {
        return $this->hasMany(PeriodMap::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Rule>
     */
    public function getRules(): ActiveQuery
    {
        return $this->hasMany(Rule::class, ['id' => 'rule_id'])->viaTable('knockout', ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplapiMap>
     */
    public function getSplapiMaps(): ActiveQuery
    {
        return $this->hasMany(SplapiMap::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatfestMap>
     */
    public function getSplatfestMaps(): ActiveQuery
    {
        return $this->hasMany(SplatfestMap::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponKdWinRate>
     */
    public function getStatWeaponKdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeaponKdWinRate::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeaponMapTrend>
     */
    public function getStatWeaponMapTrends(): ActiveQuery
    {
        return $this->hasMany(StatWeaponMapTrend::class, ['map_id' => 'id']);
    }
}
