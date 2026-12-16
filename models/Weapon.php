<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\Translator;
use app\components\helpers\TypeHelper;
use app\models\query\WeaponQuery;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

/**
 * This is the model class for table "weapon".
 *
 * @property int $id
 * @property int $type_id
 * @property string $key
 * @property string $name
 * @property int $subweapon_id
 * @property int $special_id
 * @property int $canonical_id
 * @property int $main_group_id
 *
 * @property Battle[] $battles
 * @property UserWeapon[] $userWeapons
 * @property User[] $users
 * @property Special $special
 * @property Subweapon $subweapon
 * @property WeaponType $type
 * @property Weapon $canonical
 * @property Weapon $mainReference
 */
final class Weapon extends ActiveRecord
{
    use SafeFindOneTrait;
    use openapi\Util;

    #[Override]
    public static function find(): WeaponQuery
    {
        return new WeaponQuery(static::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'weapon';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['type_id', 'key', 'name', 'subweapon_id', 'special_id'], 'required'],
            [['canonical_id', 'main_group_id'], 'required'],
            [['type_id', 'subweapon_id', 'special_id', 'canonical_id', 'main_group_id'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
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
            'type_id' => 'Type ID',
            'key' => 'Key',
            'name' => 'Name',
            'subweapon_id' => 'Subweapon ID',
            'special_id' => 'Special ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<Subweapon>
     */
    public function getSubweapon(): ActiveQuery
    {
        return $this->hasOne(Subweapon::class, ['id' => 'subweapon_id']);
    }

    /**
     * @return ActiveQuery<WeaponType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(WeaponType::class, ['id' => 'type_id']);
    }

    /**
     * @return ActiveQuery<UserWeapon>
     */
    public function getUserWeapons(): ActiveQuery
    {
        return $this->hasMany(UserWeapon::class, ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this
            ->hasMany(User::class, ['id' => 'user_id'])
            ->viaTable('user_weapon', ['weapon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getCanonical(): ActiveQuery
    {
        return $this->hasOne(static::class, ['id' => 'canonical_id']);
    }

    /**
     * @return ActiveQuery<static>
     */
    public function getMainReference(): ActiveQuery
    {
        return $this->hasOne(static::class, ['id' => 'main_group_id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type->toJsonArray(),
            'name' => Translator::translateToAll('app-weapon', $this->name),
            'sub' => $this->subweapon->toJsonArray(),
            'special' => $this->special->toJsonArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->naturalOrder()
            ->all();
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Weapon information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc1', 'Weapon'),
                        'app-weapon',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'name' => static::oapiRef(openapi\Name::class),
                'type' => static::oapiRef(WeaponType::class),
                'sub' => static::oapiRef(Subweapon::class),
                'special' => static::oapiRef(Special::class),
            ],
            'example' => $values[0]->toJsonArray(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            Special::class,
            Subweapon::class,
            WeaponType::class,
            openapi\Name::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        $model = static::find()
            ->where(['key' => 'wakaba'])
            ->limit(1)
            ->one();
        return [
            TypeHelper::instanceOf($model, static::class)->toJsonArray(),
        ];
    }
}
