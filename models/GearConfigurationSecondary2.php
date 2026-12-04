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
    public static function find()
    {
        return parent::find()->orderBy(['gear_configuration_secondary2.config_id' => SORT_ASC]);
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'gear_configuration_secondary2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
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
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'config_id' => 'Config ID',
            'ability_id' => 'Ability ID',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getConfig()
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'config_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getAbility()
    {
        return $this->hasOne(Ability2::class, ['id' => 'ability_id']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function toJsonArray(): ?array
    {
        return $this->ability ? $this->ability->toJsonArray() : null;
    }
}
