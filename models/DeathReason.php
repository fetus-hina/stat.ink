<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\DeathReasonJsonTrait;
use app\models\traits\DeathReasonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "death_reason".
 *
 * @property int $id
 * @property int|null $type_id
 * @property string $key
 * @property string $name
 * @property int|null $weapon_id
 *
 * @property BattleDeathReason[] $battleDeathReasons
 * @property Battle[] $battles
 * @property DeathReasonType|null $type
 * @property Weapon|null $weapon
 */
final class DeathReason extends ActiveRecord
{
    use DeathReasonJsonTrait;
    use DeathReasonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'death_reason';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['type_id', 'weapon_id'], 'default', 'value' => null],
            [['type_id', 'weapon_id'], 'default', 'value' => null],
            [['type_id', 'weapon_id'], 'integer'],
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['type_id'], 'exist', 'skipOnError' => true, 'targetClass' => DeathReasonType::class, 'targetAttribute' => ['type_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'type_id' => 'Type ID',
            'key' => 'Key',
            'name' => 'Name',
            'weapon_id' => 'Weapon ID',
        ];
    }

    /**
     * @return ActiveQuery<BattleDeathReason>
     */
    public function getBattleDeathReasons(): ActiveQuery
    {
        return $this->hasMany(BattleDeathReason::class, ['reason_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['id' => 'battle_id'])->viaTable('battle_death_reason', ['reason_id' => 'id']);
    }

    /**
     * @return ActiveQuery<DeathReasonType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(DeathReasonType::class, ['id' => 'type_id']);
    }

    /**
     * @return ActiveQuery<Weapon>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon::class, ['id' => 'weapon_id']);
    }
}
