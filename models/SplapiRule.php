<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splapi_rule".
 *
 * @property int $id
 * @property int $rule_id
 * @property string $name
 *
 * @property Rule $rule
 */
final class SplapiRule extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splapi_rule';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rule_id', 'name'], 'required'],
            [['rule_id'], 'default', 'value' => null],
            [['rule_id'], 'integer'],
            [['name'], 'string', 'max' => 32],
            [['name'], 'unique'],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'rule_id' => 'Rule ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Rule>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule::class, ['id' => 'rule_id']);
    }
}
