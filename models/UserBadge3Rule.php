<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "user_badge3_rule".
 *
 * @property int $user_id
 * @property int $rule_id
 * @property int $count
 *
 * @property Rule3 $rule
 * @property User $user
 */
final class UserBadge3Rule extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_badge3_rule';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['user_id', 'rule_id', 'count'], 'required'],
            [['user_id', 'rule_id', 'count'], 'default', 'value' => null],
            [['user_id', 'rule_id', 'count'], 'integer'],
            [['user_id', 'rule_id'], 'unique', 'targetAttribute' => ['user_id', 'rule_id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'rule_id' => 'Rule ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule3::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
