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
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * This is the model class for table "brand".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $strength_id
 * @property int|null $weakness_id
 *
 * @property Ability|null $strength
 * @property Ability|null $weakness
 */
final class Brand extends ActiveRecord
{
    use openapi\Util;

    #[Override]
    public static function tableName(): string
    {
        return 'brand';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['strength_id', 'weakness_id'], 'integer'],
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
            'name' => 'Name',
            'strength_id' => 'Strength ID',
            'weakness_id' => 'Weakness ID',
        ];
    }

    /**
     * @return ActiveQuery<Ability>
     */
    public function getStrength(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'strength_id']);
    }

    /**
     * @return ActiveQuery<Ability>
     */
    public function getWeakness(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'weakness_id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-brand', $this->name),
            'strength' => $this->strength !== null ? $this->strength->toJsonArray() : null,
            'weakness' => $this->weakness !== null ? $this->weakness->toJsonArray() : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $values = static::find()
            ->orderBy(['key' => SORT_ASC])
            ->all();
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Brand information'),
            'properties' => [
                'key' => static::oapiKey(
                    static::oapiKeyValueTable(
                        Yii::t('app-apidoc1', 'Brand'),
                        'app-brand',
                        $values,
                    ),
                    ArrayHelper::getColumn($values, 'key', false),
                ),
                'name' => static::oapiRef(openapi\Name::class),
                'strength' => array_merge(Ability::openApiSchema(), [
                    'description' => Yii::t('app-apidoc1', 'Common ability'),
                    'nullable' => true,
                ]),
                'weakness' => array_merge(Ability::openApiSchema(), [
                    'description' => Yii::t('app-apidoc1', 'Uncommon ability'),
                    'nullable' => true,
                ]),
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
            ->orderBy(['key' => SORT_ASC])
            ->all();
        return array_values(array_map(
            static fn ($model): array => $model->toJsonArray(),
            $models,
        ));
    }
}
