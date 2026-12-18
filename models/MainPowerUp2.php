<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\MainPowerUp2JsonTrait;
use app\models\traits\MainPowerUp2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "main_power_up2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Weapon2[] $weapon2s
 */
final class MainPowerUp2 extends ActiveRecord
{
    use MainPowerUp2JsonTrait;
    use MainPowerUp2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'main_power_up2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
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
        ];
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon2s(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['main_power_up_id' => 'id']);
    }
}
