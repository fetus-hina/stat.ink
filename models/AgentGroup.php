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
 * This is the model class for table "agent_group".
 *
 * @property int $id
 * @property string $name
 *
 * @property AgentGroupMap[] $agentGroupMaps
 */
final class AgentGroup extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'agent_group';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 64],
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
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<AgentGroupMap>
     */
    public function getAgentGroupMaps(): ActiveQuery
    {
        return $this->hasMany(AgentGroupMap::class, ['group_id' => 'id'])
            ->orderBy('{{agent_group_map}}.[[agent_name]] ASC');
    }
}
