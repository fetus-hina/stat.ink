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
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\helpers\ArrayHelper;

use function array_map;
use function array_values;

use const SORT_ASC;

/**
 * This is the model class for table "rule".
 *
 * @property int $id
 * @property int $mode_id
 * @property string $key
 * @property string $name
 * @property string $short_name
 *
 * @property Battle[] $battles
 * @property GameMode $mode
 * @property SplapiRule[] $splapiRules
 * @property StatWeapon[] $statWeapons
 * @property Weapon[] $weapons
 * @property StatWeaponBattleCount|null $statWeaponBattleCount
 */
final class Rule extends ActiveRecord
{
    use SafeFindOneTrait;
    use openapi\Util;

    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'rule';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['mode_id', 'key', 'name', 'short_name'], 'required'],
            [['mode_id'], 'integer'],
            [['key', 'short_name'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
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
            'mode_id' => 'Mode ID',
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getBattles()
    {
        return $this->hasMany(Battle::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getMode()
    {
        return $this->hasOne(GameMode::class, ['id' => 'mode_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getSplapiRules()
    {
        return $this->hasMany(SplapiRule::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getStatWeapons()
    {
        return $this->hasMany(StatWeapon::class, ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getWeapons()
    {
        return $this->hasMany(Weapon::class, ['id' => 'weapon_id'])->viaTable('stat_weapon', ['rule_id' => 'id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getStatWeaponBattleCount()
    {
        return $this->hasOne(StatWeaponBattleCount::class, ['rule_id' => 'id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'mode' => $this->mode->toJsonArray(),
            'name' => Translator::translateToAll('app-rule', $this->name),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->with('mode')
            ->orderBy(['id' => SORT_ASC])
            ->all();
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Mode information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc1', 'Mode'),
                        'app-rule',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'mode' => static::oapiRef(GameMode::class),
                'name' => static::oapiRef(openapi\Name::class),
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
            GameMode::class,
            openapi\Name::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        $values = static::find()
            ->with('mode')
            ->orderBy(['id' => SORT_ASC])
            ->all();
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            $values,
        ));
    }
}
