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
 * This is the model class for table "agent_variable3".
 *
 * @property int $id
 * @property string $key
 * @property string $value
 *
 * @property BattleAgentVariable3[] $battleAgentVariable3s
 * @property Battle3[] $battles
 * @property Salmon3[] $salmon
 * @property SalmonAgentVariable3[] $salmonAgentVariable3s
 */
final class AgentVariable3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'agent_variable3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'value'], 'required'],
            [['key'], 'string', 'max' => 63],
            [['value'], 'string', 'max' => 255],
            [['key', 'value'], 'unique', 'targetAttribute' => ['key', 'value']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'value' => 'Value',
        ];
    }

    /**
     * @return ActiveQuery<BattleAgentVariable3>
     */
    public function getBattleAgentVariable3s(): ActiveQuery
    {
        return $this->hasMany(BattleAgentVariable3::class, ['variable_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['id' => 'battle_id'])->viaTable('battle_agent_variable3', ['variable_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['id' => 'salmon_id'])->viaTable('salmon_agent_variable3', ['variable_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonAgentVariable3>
     */
    public function getSalmonAgentVariable3s(): ActiveQuery
    {
        return $this->hasMany(SalmonAgentVariable3::class, ['variable_id' => 'id']);
    }
}
