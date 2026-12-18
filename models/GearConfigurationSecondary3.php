<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear_configuration_secondary3".
 *
 * @property int $id
 * @property int $config_id
 * @property int|null $ability_id
 *
 * @property Ability3|null $ability
 * @property GearConfiguration3 $config
 */
final class GearConfigurationSecondary3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration_secondary3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['ability_id'], 'default', 'value' => null],
            [['config_id'], 'required'],
            [['config_id', 'ability_id'], 'default', 'value' => null],
            [['config_id', 'ability_id'], 'integer'],
            [['ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability3::class, 'targetAttribute' => ['ability_id' => 'id']],
            [['config_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration3::class, 'targetAttribute' => ['config_id' => 'id']],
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
     * @return ActiveQuery<Ability3>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability3::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration3>
     */
    public function getConfig(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration3::class, ['id' => 'config_id']);
    }
}
