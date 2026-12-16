<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "schedule_mode2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Schedule2[] $schedule2s
 */
final class ScheduleMode2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'schedule_mode2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Schedule2>
     */
    public function getSchedule2s(): ActiveQuery
    {
        return $this->hasMany(Schedule2::class, ['mode_id' => 'id']);
    }
}
