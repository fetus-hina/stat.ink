<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_salmon3_salmometer".
 *
 * @property int $king_smell
 * @property int $jobs
 * @property int $cleared
 */
final class StatSalmon3Salmometer extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_salmon3_salmometer';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['king_smell', 'jobs', 'cleared'], 'required'],
            [['king_smell', 'jobs', 'cleared'], 'default', 'value' => null],
            [['king_smell', 'jobs', 'cleared'], 'integer'],
            [['king_smell'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'king_smell' => 'King Smell',
            'jobs' => 'Jobs',
            'cleared' => 'Cleared',
        ];
    }
}
