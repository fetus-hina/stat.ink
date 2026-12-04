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
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "battle_edit_history".
 *
 * @property int $id
 * @property int $battle_id
 * @property string $diff
 * @property-read string|null $at
 * @property-write string|ExpressionInterface|null $at
 *
 * @property Battle|null $battle
 */
final class BattleEditHistory extends ActiveRecord
{
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'battle_edit_history';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['battle_id', 'diff'], 'required'],
            [['battle_id'], 'integer'],
            [['diff'], 'string'],
            [['at'], 'safe'],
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
            'battle_id' => 'Battle ID',
            'diff' => 'Diff',
            'at' => 'At',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getBattle()
    {
        return $this->hasOne(Battle::class, ['id' => 'battle_id']);
    }
}
