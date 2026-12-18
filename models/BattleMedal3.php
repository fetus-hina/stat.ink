<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "battle_medal3".
 *
 * @property int $id
 * @property int $battle_id
 * @property int $medal_id
 *
 * @property Battle3 $battle
 * @property Medal3 $medal
 */
final class BattleMedal3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'battle_medal3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['battle_id', 'medal_id'], 'required'],
            [['battle_id', 'medal_id'], 'default', 'value' => null],
            [['battle_id', 'medal_id'], 'integer'],
            [['battle_id', 'medal_id'], 'unique', 'targetAttribute' => ['battle_id', 'medal_id']],
            [['battle_id'], 'exist', 'skipOnError' => true, 'targetClass' => Battle3::class, 'targetAttribute' => ['battle_id' => 'id']],
            [['medal_id'], 'exist', 'skipOnError' => true, 'targetClass' => Medal3::class, 'targetAttribute' => ['medal_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'battle_id' => 'Battle ID',
            'medal_id' => 'Medal ID',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle(): ActiveQuery
    {
        return $this->hasOne(Battle3::class, ['id' => 'battle_id']);
    }

    /**
     * @return ActiveQuery<Medal3>
     */
    public function getMedal(): ActiveQuery
    {
        return $this->hasOne(Medal3::class, ['id' => 'medal_id']);
    }
}
