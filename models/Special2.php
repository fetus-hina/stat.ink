<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Special2JsonTrait;
use app\models\traits\Special2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "special2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property DeathReason2[] $deathReason2s
 * @property SalmonSpecial2[] $salmonSpecial2s
 * @property Weapon2[] $weapon2s
 */
final class Special2 extends ActiveRecord
{
    use Special2JsonTrait;
    use Special2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'special2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key', 'name'], 'string', 'max' => 32],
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
        ];
    }

    /**
     * @return ActiveQuery<DeathReason2>
     */
    public function getDeathReason2s(): ActiveQuery
    {
        return $this->hasMany(DeathReason2::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSpecial2>
     */
    public function getSalmonSpecial2s(): ActiveQuery
    {
        return $this->hasMany(SalmonSpecial2::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon2s(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['special_id' => 'id']);
    }
}
