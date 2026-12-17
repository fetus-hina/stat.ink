<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "stat_entire_user2".
 *
 * @property-read string $date
 * @property-write string|ExpressionInterface $date
 * @property int $battle_count
 * @property int $user_count
 */
final class StatEntireUser2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_entire_user2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['date', 'battle_count', 'user_count'], 'required'],
            [['date'], 'safe'],
            [['battle_count', 'user_count'], 'default', 'value' => null],
            [['battle_count', 'user_count'], 'integer'],
            [['date'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'date' => 'Date',
            'battle_count' => 'Battle Count',
            'user_count' => 'User Count',
        ];
    }
}
