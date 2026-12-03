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
 * @property integer $id
 * @property integer $schedule_id
 * @property integer|null $weapon_id
 *
 * @property SalmonSchedule2 $schedule
 * @property Weapon2|null $weapon
 */
class SalmonWeapon2 extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'salmon_weapon2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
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
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'schedule_id' => 'Schedule ID',
            'weapon_id' => 'Weapon ID',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getSchedule()
    {
        return $this->hasOne(SalmonSchedule2::class, ['id' => 'schedule_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getWeapon()
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }
}
