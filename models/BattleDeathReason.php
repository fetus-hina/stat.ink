<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattleDeathReasonJsonTrait;
use app\models\traits\BattleDeathReasonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_death_reason".
 *
 * @property int $battle_id
 * @property int $reason_id
 * @property int $count
 *
 * @property Battle $battle
 * @property DeathReason $reason
 */
final class BattleDeathReason extends ActiveRecord
{
    use BattleDeathReasonJsonTrait;
    use BattleDeathReasonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_death_reason';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['battle_id', 'reason_id', 'count'], 'required'],
            [['battle_id', 'reason_id', 'count'], 'default', 'value' => null],
            [['battle_id', 'reason_id', 'count'], 'integer'],
            [['battle_id', 'reason_id'], 'unique', 'targetAttribute' => ['battle_id', 'reason_id']],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['reason_id'], 'exist', 'skipOnError' => true, 'targetClass' => DeathReason::class, 'targetAttribute' => ['reason_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'battle_id' => 'Battle ID',
            'reason_id' => 'Reason ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<DeathReason>
     */
    public function getReason(): ActiveQuery
    {
        return $this->hasOne(DeathReason::class, ['id' => 'reason_id']);
    }
}
