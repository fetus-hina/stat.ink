<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "agent_group_map".
 *
 * @property int $group_id
 * @property string $agent_name
 *
 * @property AgentGroup $group
 */
final class AgentGroupMap extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'agent_group_map';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['group_id', 'agent_name'], 'required'],
            [['group_id'], 'default', 'value' => null],
            [['group_id'], 'integer'],
            [['agent_name'], 'string', 'max' => 64],
            [['group_id', 'agent_name'], 'unique', 'targetAttribute' => ['group_id', 'agent_name']],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => AgentGroup::class, 'targetAttribute' => ['group_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'group_id' => 'Group ID',
            'agent_name' => 'Agent Name',
        ];
    }

    /**
     * @return ActiveQuery<AgentGroup>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(AgentGroup::class, ['id' => 'group_id']);
    }
}
