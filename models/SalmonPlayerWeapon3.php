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
 * This is the model class for table "salmon_player_weapon3".
 *
 * @property int $player_id
 * @property int $wave
 * @property int|null $weapon_id
 *
 * @property SalmonPlayer3 $player
 * @property SalmonWeapon3|null $weapon
 */
final class SalmonPlayerWeapon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_player_weapon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['weapon_id'], 'default', 'value' => null],
            [['player_id', 'wave'], 'required'],
            [['player_id', 'wave', 'weapon_id'], 'default', 'value' => null],
            [['player_id', 'wave', 'weapon_id'], 'integer'],
            [['player_id', 'wave'], 'unique', 'targetAttribute' => ['player_id', 'wave']],
            [['player_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonPlayer3::class, 'targetAttribute' => ['player_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWeapon3::class, 'targetAttribute' => ['weapon_id' => 'id']],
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
     * @return ActiveQuery<SalmonPlayer3>
     */
    public function getPlayer(): ActiveQuery
    {
        return $this->hasOne(SalmonPlayer3::class, ['id' => 'player_id']);
    }

    /**
     * @return ActiveQuery<SalmonWeapon3>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(SalmonWeapon3::class, ['id' => 'weapon_id']);
    }
}
