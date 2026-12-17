<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonWaterLevel2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_water_level2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $splatnet
 *
 * @property Salmon3UserStatsEvent[] $salmon3UserStatsEvents
 * @property SalmonWave2[] $salmonWave2s
 * @property SalmonWave3[] $salmonWave3s
 * @property StatSalmon3MapKingTide[] $statSalmon3MapKingTides
 * @property StatSalmon3TideEvent[] $statSalmon3TideEvents
 */
final class SalmonWaterLevel2 extends ActiveRecord
{
    use SalmonWaterLevel2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_water_level2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name', 'splatnet'], 'string', 'max' => 32],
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
            'splatnet' => 'Splatnet',
        ];
    }

    /**
     * @return ActiveQuery<Salmon3UserStatsEvent>
     */
    public function getSalmon3UserStatsEvents(): ActiveQuery
    {
        return $this->hasMany(Salmon3UserStatsEvent::class, ['tide_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWave2>
     */
    public function getSalmonWave2s(): ActiveQuery
    {
        return $this->hasMany(SalmonWave2::class, ['water_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWave3>
     */
    public function getSalmonWave3s(): ActiveQuery
    {
        return $this->hasMany(SalmonWave3::class, ['tide_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3MapKingTide>
     */
    public function getStatSalmon3MapKingTides(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3MapKingTide::class, ['tide_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3TideEvent>
     */
    public function getStatSalmon3TideEvents(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3TideEvent::class, ['tide_id' => 'id']);
    }
}
