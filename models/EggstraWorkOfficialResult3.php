<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "eggstra_work_official_result3".
 *
 * @property int $schedule_id
 * @property int $gold
 * @property int $silver
 * @property int $bronze
 *
 * @property SalmonSchedule3 $schedule
 */
final class EggstraWorkOfficialResult3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'eggstra_work_official_result3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id', 'gold', 'silver', 'bronze'], 'required'],
            [['schedule_id', 'gold', 'silver', 'bronze'], 'default', 'value' => null],
            [['schedule_id', 'gold', 'silver', 'bronze'], 'integer'],
            [['schedule_id'], 'unique'],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'gold' => 'Gold',
            'silver' => 'Silver',
            'bronze' => 'Bronze',
        ];
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSchedule(): ActiveQuery
    {
        return $this->hasOne(SalmonSchedule3::class, ['id' => 'schedule_id']);
    }
}
