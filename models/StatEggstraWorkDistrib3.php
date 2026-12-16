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
 * This is the model class for table "stat_eggstra_work_distrib3".
 *
 * @property int $schedule_id
 * @property int $golden_egg
 * @property int $users
 *
 * @property SalmonSchedule3 $schedule
 */
final class StatEggstraWorkDistrib3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_eggstra_work_distrib3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['schedule_id', 'golden_egg', 'users'], 'required'],
            [['schedule_id', 'golden_egg', 'users'], 'default', 'value' => null],
            [['schedule_id', 'golden_egg', 'users'], 'integer'],
            [['schedule_id', 'golden_egg'], 'unique', 'targetAttribute' => ['schedule_id', 'golden_egg']],
            [['schedule_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonSchedule3::class, 'targetAttribute' => ['schedule_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'schedule_id' => 'Schedule ID',
            'golden_egg' => 'Golden Egg',
            'users' => 'Users',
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
