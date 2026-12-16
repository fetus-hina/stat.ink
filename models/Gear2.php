<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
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

use function array_map;
use function array_merge;
use function array_values;

use const SORT_ASC;

/**
 * This is the model class for table "gear2".
 *
 * @property int $id
 * @property string $key
 * @property int $type_id
 * @property int $brand_id
 * @property string $name
 * @property int|null $ability_id
 * @property int|null $splatnet
 *
 * @property Ability2|null $ability
 * @property Brand2 $brand
 * @property GearType $type
 */
final class Gear2 extends ActiveRecord
{
    use openapi\Util;

    private ?string $translatedName = null;

    #[Override]
    public static function tableName(): string
    {
        return 'gear2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'type_id', 'brand_id', 'name'], 'required'],
            [['type_id', 'brand_id', 'ability_id', 'splatnet'], 'default', 'value' => null],
            [['type_id', 'brand_id', 'ability_id', 'splatnet'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['splatnet'], 'unique'],
            [['ability_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Ability2::class,
                'targetAttribute' => ['ability_id' => 'id'],
            ],
            [['brand_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Brand2::class,
                'targetAttribute' => ['brand_id' => 'id'],
            ],
            [['type_id'], 'exist', 'skipOnError' => true,
                'targetClass' => GearType::class,
                'targetAttribute' => ['type_id' => 'id'],
            ],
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
            'splatnet' => 'Splatnet',
        ];
    }

    /**
     * @return ActiveQuery<Ability2>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<Brand2>
     */
    public function getBrand(): ActiveQuery
    {
        return $this->hasOne(Brand2::class, ['id' => 'brand_id']);
    }

    /**
     * @return ActiveQuery<GearType>
     */
    public function getType(): ActiveQuery
    {
        return $this->hasOne(GearType::class, ['id' => 'type_id']);
    }

    public function getTranslatedName(): string
    {
        if ($this->translatedName === null) {
            $this->translatedName = Yii::t('app-gear2', $this->name);
        }
        return $this->translatedName;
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
            'name' => Translator::translateToAll('app-gear2', $this->name),
            'primary_ability' => $this->ability !== null ? $this->ability->toJsonArray() : null,
            'splatnet' => $this->splatnet,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        $row = static::find()
            ->orderBy(['key' => SORT_ASC])
            ->limit(1)
            ->one();

        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc2', 'Gear information'),
            'properties' => [
                'key' => static::oapiKey(),
                'type' => static::oapiRef(GearType::class),
                'brand' => static::oapiRef(Brand2::class),
                'name' => static::oapiRef(openapi\Name::class),
                'primary_ability' => array_merge(Ability2::openApiSchema(), [
                    'nullable' => true,
                ]),
                'splatnet' => static::oapiRef(openapi\SplatNet2ID::class),
            ],
            'example' => [
                TypeHelper::instanceOf($row, static::class)->toJsonArray(),
            ],
        ];
    }

    /**
     * @return class-string[]
     */
    public static function openApiDepends(): array
    {
        return [
            Ability2::class,
            Brand2::class,
            GearType::class,
            openapi\Name::class,
            openapi\SplatNet2ID::class,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function openapiExample(): array
    {
        return array_values(array_map(
            static fn (self $model): array => $model->toJsonArray(),
            static::find()
                ->orderBy(['key' => SORT_ASC])
                ->limit(5)
                ->all(),
        ));
    }
}
