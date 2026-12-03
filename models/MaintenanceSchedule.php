<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\MaintenanceScheduleQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "maintenance_schedule".
 *
 * @property integer $id
 * @property string $reason
 * @property string $start_at
 * @property string $end_at
 * @property boolean $enabled
 */
class MaintenanceSchedule extends ActiveRecord
{
    #[Override]
    public static function find(): MaintenanceScheduleQuery
    {
        return new MaintenanceScheduleQuery(static::class);
    }

    #[Override]
    public static function tableName()
    {
        return 'maintenance_schedule';
    }

    #[Override]
    public function rules()
    {
        return [
            [['reason', 'start_at', 'end_at'], 'required'],
            [['reason'], 'string'],
            [['start_at', 'end_at'], 'safe'],
            [['enabled'], 'boolean'],
        ];
    }

    #[Override]
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'reason' => 'Reason',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'enabled' => 'Enabled',
        ];
    }
}
