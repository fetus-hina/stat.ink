<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use const SORT_ASC;

/**
 * This is the model class for table "gear_configuration_secondary2".
 *
 * @property int $id
 * @property int $config_id
 * @property int|null $ability_id
 *
 * @property GearConfiguration2 $config
 * @property Ability2|null $ability
 */
final class GearConfigurationSecondary2 extends ActiveRecord
{
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()->orderBy(['gear_configuration_secondary2.config_id' => SORT_ASC]);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration_secondary2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['config_id'], 'required'],
            [['config_id', 'ability_id'], 'default', 'value' => null],
            [['config_id', 'ability_id'], 'integer'],
            [['config_id'], 'exist', 'skipOnError' => true,
                'targetClass' => GearConfiguration2::class,
                'targetAttribute' => ['config_id' => 'id'],
            ],
            [['ability_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Ability2::class,
                'targetAttribute' => ['ability_id' => 'id'],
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
            'config_id' => 'Config ID',
            'ability_id' => 'Ability ID',
        ];
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getConfig(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'config_id']);
    }

    /**
     * @return ActiveQuery<Ability2>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'ability_id']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function toJsonArray(): ?array
    {
        return $this->ability !== null ? $this->ability->toJsonArray() : null;
    }
}
