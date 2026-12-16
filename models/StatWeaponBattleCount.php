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
 * This is the model class for table "stat_weapon_battle_count".
 *
 * @property int $rule_id
 * @property int $count
 *
 * @property Rule $rule
 */
final class StatWeaponBattleCount extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_weapon_battle_count';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['count'], 'required'],
            [['count'], 'default', 'value' => null],
            [['count'], 'integer'],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule::class, 'targetAttribute' => ['rule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'rule_id' => 'Rule ID',
            'count' => 'Count',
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
