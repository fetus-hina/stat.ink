<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GearConfigurationSecondaryJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear_configuration_secondary".
 *
 * @property int $id
 * @property int $config_id
 * @property int|null $ability_id
 *
 * @property Ability|null $ability
 * @property GearConfiguration $config
 */
final class GearConfigurationSecondary extends ActiveRecord
{
    use GearConfigurationSecondaryJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration_secondary';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['ability_id'], 'default', 'value' => null],
            [['config_id'], 'required'],
            [['config_id', 'ability_id'], 'default', 'value' => null],
            [['config_id', 'ability_id'], 'integer'],
            [['ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability::class, 'targetAttribute' => ['ability_id' => 'id']],
            [['config_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration::class, 'targetAttribute' => ['config_id' => 'id']],
        ];
    }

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
     * @return ActiveQuery<Ability>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration>
     */
    public function getConfig(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration::class, ['id' => 'config_id']);
    }
}
