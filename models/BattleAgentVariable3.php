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
 * This is the model class for table "battle_agent_variable3".
 *
 * @property int $battle_id
 * @property int $variable_id
 *
 * @property Battle3 $battle
 * @property AgentVariable3 $variable
 */
final class BattleAgentVariable3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle_agent_variable3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['battle_id', 'variable_id'], 'required'],
            [['battle_id', 'variable_id'], 'default', 'value' => null],
            [['battle_id', 'variable_id'], 'integer'],
            [['battle_id', 'variable_id'], 'unique', 'targetAttribute' => ['battle_id', 'variable_id']],
            [['variable_id'], 'exist', 'skipOnError' => true, 'targetClass' => AgentVariable3::class, 'targetAttribute' => ['variable_id' => 'id']],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle3::class, 'targetAttribute' => ['battle_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'battle_id' => 'Battle ID',
            'variable_id' => 'Variable ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle3::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<AgentVariable3>
     */
    public function getVariable(): ActiveQuery
    {
        return $this->hasOne(AgentVariable3::class, ['id' => 'variable_id']);
    }
}
