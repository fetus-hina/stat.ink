<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GearConfigurationSecondary2JsonTrait;
use app\models\traits\GearConfigurationSecondary2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gear_configuration_secondary2".
 *
 * @property int $id
 * @property int $config_id
 * @property int|null $ability_id
 *
 * @property Ability2|null $ability
 * @property GearConfiguration2 $config
 */
final class GearConfigurationSecondary2 extends ActiveRecord
{
    use GearConfigurationSecondary2JsonTrait;
    use GearConfigurationSecondary2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'gear_configuration_secondary2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['ability_id'], 'default', 'value' => null],
            [['config_id'], 'required'],
            [['config_id', 'ability_id'], 'default', 'value' => null],
            [['config_id', 'ability_id'], 'integer'],
            [['ability_id'], 'exist', 'skipOnError' => true, 'targetClass' => Ability2::class, 'targetAttribute' => ['ability_id' => 'id']],
            [['config_id'], 'exist', 'skipOnError' => true, 'targetClass' => GearConfiguration2::class, 'targetAttribute' => ['config_id' => 'id']],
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
     * @return ActiveQuery<Ability2>
     */
    public function getAbility(): ActiveQuery
    {
        return $this->hasOne(Ability2::class, ['id' => 'ability_id']);
    }

    /**
     * @return ActiveQuery<GearConfiguration2>
     */
    public function getConfig(): ActiveQuery
    {
        return $this->hasOne(GearConfiguration2::class, ['id' => 'config_id']);
    }
}
