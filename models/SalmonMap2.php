<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonMap2JsonTrait;
use app\models\traits\SalmonMap2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_map2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $splatnet_hint
 * @property string $short_name
 *
 * @property Salmon2[] $salmon2s
 * @property SalmonSchedule2[] $salmonSchedule2s
 * @property StatSalmon2ClearRate|null $statSalmon2ClearRate
 * @property StatSalmon2WeaponClearRate[] $statSalmon2WeaponClearRates
 * @property Weapon2[] $weapons
 */
final class SalmonMap2 extends ActiveRecord
{
    use SalmonMap2JsonTrait;
    use SalmonMap2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_map2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet_hint'], 'default', 'value' => null],
            [['key', 'name', 'short_name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name', 'short_name'], 'string', 'max' => 32],
            [['splatnet_hint'], 'string', 'max' => 255],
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
            'splatnet_hint' => 'Splatnet Hint',
            'short_name' => 'Short Name',
        ];
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon2s(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['stage_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSchedule2>
     */
    public function getSalmonSchedule2s(): ActiveQuery
    {
        return $this->hasMany(SalmonSchedule2::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon2ClearRate>
     */
    public function getStatSalmon2ClearRate(): ActiveQuery
    {
        return $this->hasOne(StatSalmon2ClearRate::class, ['stage_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon2WeaponClearRate>
     */
    public function getStatSalmon2WeaponClearRates(): ActiveQuery
    {
        return $this->hasMany(StatSalmon2WeaponClearRate::class, ['stage_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapons(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['id' => 'weapon_id'])->viaTable('stat_salmon2_weapon_clear_rate', ['stage_id' => 'id']);
    }
}
