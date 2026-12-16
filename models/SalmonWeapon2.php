<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_weapon2".
 *
 * @property int $id
 * @property int $schedule_id
 * @property int|null $weapon_id
 *
 * @property SalmonSchedule2 $schedule
 * @property Weapon2|null $weapon
 */
final class SalmonWeapon2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_weapon2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id'], 'required'],
            [['schedule_id', 'weapon_id'], 'default', 'value' => null],
            [['schedule_id', 'weapon_id'], 'integer'],
            [['schedule_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonSchedule2::class,
                'targetAttribute' => ['schedule_id' => 'id'],
            ],
            [['weapon_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Weapon2::class,
                'targetAttribute' => ['weapon_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'schedule_id' => 'Schedule ID',
            'weapon_id' => 'Weapon ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonSchedule2>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(SalmonSchedule2::class, ['id' => 'schedule_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }
}
