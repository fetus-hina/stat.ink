<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_player_special_use2".
 *
 * @property int $player_id
 * @property int $wave
 * @property int $count
 *
 * @property SalmonPlayer2 $player
 */
final class SalmonPlayerSpecialUse2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_player_special_use2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['player_id', 'wave', 'count'], 'required'],
            [['player_id', 'wave', 'count'], 'default', 'value' => null],
            [['player_id', 'wave', 'count'], 'integer'],
            [['player_id', 'wave'], 'unique', 'targetAttribute' => ['player_id', 'wave']],
            [['player_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SalmonPlayer2::class,
                'targetAttribute' => ['player_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'player_id' => 'Player ID',
            'wave' => 'Wave',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getPlayer(): ActiveQuery
    {
        return $this->hasOne(SalmonPlayer2::class, ['id' => 'player_id']);
    }
}
