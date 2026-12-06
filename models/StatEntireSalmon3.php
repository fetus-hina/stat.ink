<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "stat_entire_salmon3".
 *
 * @property-read string $date
 * @property-write string|ExpressionInterface $date
 * @property int $jobs
 * @property int $users
 */
final class StatEntireSalmon3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_entire_salmon3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['date', 'jobs', 'users'], 'required'],
            [['date'], 'safe'],
            [['jobs', 'users'], 'default', 'value' => null],
            [['jobs', 'users'], 'integer'],
            [['date'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'date' => 'Date',
            'jobs' => 'Jobs',
            'users' => 'Users',
        ];
    }
}
