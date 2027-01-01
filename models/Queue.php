<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "queue".
 *
 * @property int $id
 * @property string $channel
 * @property resource $job
 * @property int $pushed_at
 * @property int|null $reserved_at
 * @property int|null $done_at
 * @property int $delay
 * @property int $ttr
 * @property int|null $attempt
 * @property int $priority
 */
final class Queue extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'queue';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['reserved_at', 'done_at', 'attempt'], 'default', 'value' => null],
            [['delay'], 'default', 'value' => 0],
            [['priority'], 'default', 'value' => 1024],
            [['channel', 'job', 'pushed_at', 'ttr'], 'required'],
            [['job'], 'string'],
            [['pushed_at', 'reserved_at', 'done_at', 'delay', 'ttr', 'attempt', 'priority'], 'default', 'value' => null],
            [['pushed_at', 'reserved_at', 'done_at', 'delay', 'ttr', 'attempt', 'priority'], 'integer'],
            [['channel'], 'string', 'max' => 255],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'channel' => 'Channel',
            'job' => 'Job',
            'pushed_at' => 'Pushed At',
            'reserved_at' => 'Reserved At',
            'done_at' => 'Done At',
            'delay' => 'Delay',
            'ttr' => 'Ttr',
            'attempt' => 'Attempt',
            'priority' => 'Priority',
        ];
    }
}
