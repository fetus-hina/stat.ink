<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\BattleDeathReason2JsonTrait;
use app\models\traits\BattleDeathReason2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_death_reason2".
 *
 * @property int $battle_id
 * @property int $reason_id
 * @property int $count
 *
 * @property Battle2 $battle
 * @property DeathReason2 $reason
 */
final class BattleDeathReason2 extends ActiveRecord
{
    use BattleDeathReason2JsonTrait;
    use BattleDeathReason2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'battle_death_reason2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['battle_id', 'reason_id', 'count'], 'required'],
            [['battle_id', 'reason_id', 'count'], 'default', 'value' => null],
            [['battle_id', 'reason_id', 'count'], 'integer'],
            [['battle_id', 'reason_id'], 'unique', 'targetAttribute' => ['battle_id', 'reason_id']],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle2::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['reason_id'], 'exist', 'skipOnError' => true, 'targetClass' => DeathReason2::class, 'targetAttribute' => ['reason_id' => 'id']],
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
     * @return ActiveQuery<Battle2>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle2::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<DeathReason2>
     */
    public function getReason(): ActiveQuery
    {
        return $this->hasOne(DeathReason2::class, ['id' => 'reason_id']);
    }
}
