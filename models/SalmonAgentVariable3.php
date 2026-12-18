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
 * This is the model class for table "salmon_agent_variable3".
 *
 * @property int $salmon_id
 * @property int $variable_id
 *
 * @property Salmon3 $salmon
 * @property AgentVariable3 $variable
 */
final class SalmonAgentVariable3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_agent_variable3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['salmon_id', 'variable_id'], 'required'],
            [['salmon_id', 'variable_id'], 'default', 'value' => null],
            [['salmon_id', 'variable_id'], 'integer'],
            [['salmon_id', 'variable_id'], 'unique', 'targetAttribute' => ['salmon_id', 'variable_id']],
            [['variable_id'], 'exist', 'skipOnError' => true, 'targetClass' => AgentVariable3::class, 'targetAttribute' => ['variable_id' => 'id']],
            [['salmon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Salmon3::class, 'targetAttribute' => ['salmon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'salmon_id' => 'Salmon ID',
            'variable_id' => 'Variable ID',
        ];
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasOne(Salmon3::class, ['id' => 'salmon_id']);
    }

    /**
     * @return ActiveQuery<AgentVariable3>
     */
    public function getVariable(): ActiveQuery
    {
        return $this->hasOne(AgentVariable3::class, ['id' => 'variable_id']);
    }
}
