<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\TurfwarWinBonusQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "turfwar_win_bonus".
 *
 * @property int $id
 * @property int $bonus
 * @property string $start_at
 */
final class TurfwarWinBonus extends ActiveRecord
{
    #[Override]
    public static function find(): TurfwarWinBonusQuery
    {
        return new TurfwarWinBonusQuery(static::class);
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'turfwar_win_bonus';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['bonus', 'start_at'], 'required'],
            [['bonus'], 'integer'],
            [['start_at'], 'safe'],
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
            'bonus' => 'Bonus',
            'start_at' => 'Start At',
        ];
    }
}
