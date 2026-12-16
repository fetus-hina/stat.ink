<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_salmon2_weapon_clear_rate".
 *
 * @property int $stage_id
 * @property int $weapon_id
 * @property int $plays
 * @property int $cleared
 * @property string $last_data_at
 *
 * @property SalmonMap2 $stage
 * @property Weapon2 $weapon
 */
final class StatSalmon2WeaponClearRate extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_salmon2_weapon_clear_rate';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stage_id', 'weapon_id', 'plays', 'cleared', 'last_data_at'], 'required'],
            [['stage_id', 'weapon_id', 'plays', 'cleared'], 'default', 'value' => null],
            [['stage_id', 'weapon_id', 'plays', 'cleared'], 'integer'],
            [['last_data_at'], 'safe'],
            [['stage_id', 'weapon_id'], 'unique',
                'targetAttribute' => ['stage_id', 'weapon_id'],
            ],
            [['stage_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => SalmonMap2::class,
                'targetAttribute' => ['stage_id' => 'id'],
            ],
            [['weapon_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Weapon2::class,
                'targetAttribute' => ['weapon_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'stage_id' => 'Stage ID',
            'weapon_id' => 'Weapon ID',
            'plays' => 'Plays',
            'cleared' => 'Cleared',
            'last_data_at' => 'Last Data At',
        ];
    }

    /**
     * @return ActiveQuery<SalmonMap2>
     */
    public function getStage(): ActiveQuery
    {
        return $this->hasOne(SalmonMap2::class, ['id' => 'stage_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }
}
