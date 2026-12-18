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
 * This is the model class for table "salmon_schedule_weapon3".
 *
 * @property int $id
 * @property int $schedule_id
 * @property int|null $weapon_id
 * @property int|null $random_id
 *
 * @property SalmonRandom3|null $random
 * @property SalmonSchedule3 $schedule
 * @property SalmonWeapon3|null $weapon
 */
final class SalmonScheduleWeapon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_schedule_weapon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['weapon_id', 'random_id'], 'default', 'value' => null],
            [['schedule_id'], 'required'],
            [['schedule_id', 'weapon_id', 'random_id'], 'default', 'value' => null],
            [['schedule_id', 'weapon_id', 'random_id'], 'integer'],
            [['random_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonRandom3::class, 'targetAttribute' => ['random_id' => 'id']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWeapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'schedule_id' => 'Schedule ID',
            'weapon_id' => 'Weapon ID',
            'random_id' => 'Random ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonRandom3>
     */
    public function getRandom(): ActiveQuery
    {
        return $this->hasOne(SalmonRandom3::class, ['id' => 'random_id']);
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(SalmonSchedule3::class, ['id' => 'schedule_id']);
    }

    /**
     * @return ActiveQuery<SalmonWeapon3>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(SalmonWeapon3::class, ['id' => 'weapon_id']);
    }
}
