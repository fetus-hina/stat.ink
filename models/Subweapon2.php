<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Subweapon2JsonTrait;
use app\models\traits\Subweapon2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "subweapon2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property DeathReason2[] $deathReason2s
 * @property Weapon2[] $weapon2s
 */
final class Subweapon2 extends ActiveRecord
{
    use Subweapon2JsonTrait;
    use Subweapon2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'subweapon2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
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
        return $this->hasMany(DeathReason2::class, ['subweapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon2s(): ActiveQuery
    {
        return $this->hasMany(Weapon2::class, ['subweapon_id' => 'id']);
    }
}
