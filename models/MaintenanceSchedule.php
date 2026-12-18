<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\MaintenanceScheduleQuery;
use app\models\traits\MaintenanceScheduleTrait;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "maintenance_schedule".
 *
 * @property int $id
 * @property string $reason
 * @property-read string $start_at
 * @property-write string|ExpressionInterface $start_at
 * @property-read string $end_at
 * @property-write string|ExpressionInterface $end_at
 * @property bool $enabled
 */
final class MaintenanceSchedule extends ActiveRecord
{
    use MaintenanceScheduleTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'maintenance_schedule';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['enabled'], 'default', 'value' => 1],
            [['reason', 'start_at', 'end_at'], 'required'],
            [['reason'], 'string'],
            [['start_at', 'end_at'], 'safe'],
            [['enabled'], 'boolean'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'reason' => 'Reason',
            'start_at' => 'Start At',
            'end_at' => 'End At',
            'enabled' => 'Enabled',
        ];
    }

    #[Override]
    public static function find(): MaintenanceScheduleQuery
    {
        return new MaintenanceScheduleQuery(self::class);
    }
}
