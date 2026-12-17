<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "agent_attribute".
 *
 * @property int $id
 * @property string $name
 * @property bool $is_automated
 * @property string|null $link_url
 */
final class AgentAttribute extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'agent_attribute';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['link_url'], 'default', 'value' => null],
            [['name', 'is_automated'], 'required'],
            [['is_automated'], 'boolean'],
            [['name'], 'string', 'max' => 64],
            [['link_url'], 'string', 'max' => 256],
            [['name'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'is_automated' => 'Is Automated',
            'link_url' => 'Link Url',
        ];
    }
}
