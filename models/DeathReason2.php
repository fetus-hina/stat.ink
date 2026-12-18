<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\DeathReason2JsonTrait;
use app\models\traits\DeathReason2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "death_reason2".
 *
 * @property int $id
 * @property string $key
 * @property int|null $type_id
 * @property int|null $weapon_id
 * @property int|null $subweapon_id
 * @property int|null $special_id
 * @property string $name
 *
 * @property BattleDeathReason2[] $battleDeathReason2s
 * @property Battle2[] $battles
 * @property Special2|null $special
 * @property Subweapon2|null $subweapon
 * @property DeathReasonType2|null $type
 * @property Weapon2|null $weapon
 */
final class DeathReason2 extends ActiveRecord
{
    use DeathReason2JsonTrait;
    use DeathReason2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'death_reason2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['type_id', 'weapon_id', 'subweapon_id', 'special_id'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['type_id', 'weapon_id', 'subweapon_id', 'special_id'], 'default', 'value' => null],
            [['type_id', 'weapon_id', 'subweapon_id', 'special_id'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['type_id'], 'exist', 'skipOnError' => true, 'targetClass' => DeathReasonType2::class, 'targetAttribute' => ['type_id' => 'id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special2::class, 'targetAttribute' => ['special_id' => 'id']],
            [['subweapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Subweapon2::class, 'targetAttribute' => ['subweapon_id' => 'id']],
            [['weapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Weapon2::class, 'targetAttribute' => ['weapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'type_id' => 'Type ID',
            'weapon_id' => 'Weapon ID',
            'subweapon_id' => 'Subweapon ID',
            'special_id' => 'Special ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<BattleDeathReason2>
     */
    public function getBattleDeathReason2s(): ActiveQuery
    {
        return $this->hasMany(BattleDeathReason2::class, ['reason_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['id' => 'battle_id'])->viaTable('battle_death_reason2', ['reason_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special2>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special2::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<Subweapon2>
     */
    public function getSubweapon(): ActiveQuery
    {
        return $this->hasOne(Subweapon2::class, ['id' => 'subweapon_id']);
    }

    /**
     * @return ActiveQuery<DeathReasonType2>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(DeathReasonType2::class, ['id' => 'type_id']);
    }

    /**
     * @return ActiveQuery<Weapon2>
     */
    public function getWeapon(): ActiveQuery
    {
        return $this->hasOne(Weapon2::class, ['id' => 'weapon_id']);
    }
}
