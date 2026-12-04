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
 * This is the model class for table "gear_type".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Ability3[] $ability3s
 * @property Gear[] $gears
 * @property Gear2[] $gear2s
 */
final class GearType extends ActiveRecord
{
    use openapi\Util;

    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'gear_type';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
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
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Ability3>
     */
    public function getAbility3s(): ActiveQuery
    {
        return $this->hasMany(Ability3::class, ['gear_type_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear>
     */
    public function getGears(): ActiveQuery
    {
        return $this->hasMany(Gear::class, ['type_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gear2>
     */
    public function getGear2s(): ActiveQuery
    {
        return $this->hasMany(Gear2::class, ['type_id' => 'id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-gear', $this->name),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Gear type information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc1', 'Gear Type'),
                        'app-gear',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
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
            openapi\Name::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        $models = static::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();
        return array_values(array_map(
            static fn ($model) => $model->toJsonArray(),
            $models,
        ));
    }
}
