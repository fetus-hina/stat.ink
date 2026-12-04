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
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'splapi_rule';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['rule_id', 'name'], 'required'],
            [['rule_id'], 'integer'],
            [['name'], 'string', 'max' => 32],
            [['name'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'rule_id' => 'Rule ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getRule()
    {
        return $this->hasOne(Rule::class, ['id' => 'rule_id']);
    }
}
