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
 * This is the model class for table "salmon_player_weapon2".
 *
 * @property int $player_id
 * @property int $wave
 * @property int $weapon_id
 *
 * @property SalmonMainWeapon2 $weapon
 * @property SalmonPlayer2 $player
 */
final class SalmonPlayerWeapon2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_player_weapon2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['player_id', 'wave', 'weapon_id'], 'required'],
            [['player_id', 'wave', 'weapon_id'], 'default', 'value' => null],
            [['player_id', 'wave', 'weapon_id'], 'integer'],
            [['player_id', 'wave'], 'unique', 'targetAttribute' => ['player_id', 'wave']],
            [['weapon_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonMainWeapon2::class,
                'targetAttribute' => ['weapon_id' => 'id'],
            ],
            [['player_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonPlayer2::class,
                'targetAttribute' => ['player_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'player_id' => 'Player ID',
            'wave' => 'Wave',
            'weapon_id' => 'Weapon ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonMainWeapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(SalmonMainWeapon2::class, ['id' => 'weapon_id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getPlayer(): ActiveQuery
    {
        return $this->hasOne(SalmonPlayer2::class, ['id' => 'player_id']);
    }
}
