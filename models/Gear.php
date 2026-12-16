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
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function array_merge;

/**
 * This is the model class for table "gear".
 *
 * @property int $id
 * @property string $key
 * @property int $type_id
 * @property int $brand_id
 * @property string $name
 * @property int $ability_id
 *
 * @property Ability $ability
 * @property Brand $brand
 * @property GearType $type
 */
final class Gear extends ActiveRecord
{
    use openapi\Util;

    #[Override]
    public static function tableName(): string
    {
        return 'gear';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'type_id', 'brand_id', 'name', 'ability_id'], 'required'],
            [['type_id', 'brand_id', 'ability_id'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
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
            'key' => 'Key',
            'type_id' => 'Type ID',
            'brand_id' => 'Brand ID',
            'name' => 'Name',
            'ability_id' => 'Ability ID',
        ];
    }

    /**
     * @return ActiveQuery<Ability>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<Brand>
     */
    public function getBrand(): ActiveQuery
    {
        return $this->hasOne(Brand::class, ['id' => 'brand_id']);
    }

    /**
     * @return ActiveQuery<GearType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(GearType::class, ['id' => 'type_id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type->toJsonArray(),
            'brand' => $this->brand->toJsonArray(),
            'name' => Translator::translateToAll('app-gear', $this->name),
            'primary_ability' => $this->ability->toJsonArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Gear information'),
            'properties' => [
                'key' => static::oapiKey(),
                'name' => static::oapiRef(openapi\Name::class),
                'type' => static::oapiRef(GearType::class),
                'brand' => array_merge(Brand::openApiSchema(), [
                    'description' => Yii::t('app-apidoc1', 'Brand information'),
                    'nullable' => true,
                ]),
                'primary_ability' => array_merge(Ability::openApiSchema(), [
                    'description' => Yii::t('app-apidoc1', 'Primary ability information'),
                    'nullable' => true,
                ]),
            ],
            'example' => static::openapiExample(),
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            GearType::class,
            openapi\Name::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        $model = static::find()
            ->andWhere(['key' => 'basic_tee'])
            ->limit(1)
            ->one();
        return [
            TypeHelper::instanceOf($model, static::class)->toJsonArray(),
        ];
    }
}
