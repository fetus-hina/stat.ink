<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_salmon3_tide_event".
 *
 * @property int|null $stage_id
 * @property int|null $big_stage_id
 * @property int $tide_id
 * @property int|null $event_id
 * @property int $jobs
 * @property int $cleared
 *
 * @property BigrunMap3|null $bigStage
 * @property SalmonEvent3|null $event
 * @property SalmonMap3|null $stage
 * @property SalmonWaterLevel2 $tide
 */
final class StatSalmon3TideEvent extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_salmon3_tide_event';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['stage_id', 'big_stage_id', 'event_id'], 'default', 'value' => null],
            [['stage_id', 'big_stage_id', 'tide_id', 'event_id', 'jobs', 'cleared'], 'default', 'value' => null],
            [['stage_id', 'big_stage_id', 'tide_id', 'event_id', 'jobs', 'cleared'], 'integer'],
            [['tide_id', 'jobs', 'cleared'], 'required'],
            [['big_stage_id'], 'exist', 'skipOnError' => true, 'targetClass' => BigrunMap3::class, 'targetAttribute' => ['big_stage_id' => 'id']],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonEvent3::class, 'targetAttribute' => ['event_id' => 'id']],
            [['stage_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap3::class, 'targetAttribute' => ['stage_id' => 'id']],
            [['tide_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWaterLevel2::class, 'targetAttribute' => ['tide_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'stage_id' => 'Stage ID',
            'big_stage_id' => 'Big Stage ID',
            'tide_id' => 'Tide ID',
            'event_id' => 'Event ID',
            'jobs' => 'Jobs',
            'cleared' => 'Cleared',
        ];
    }

    /**
     * @return ActiveQuery<BigrunMap3>
     */
    public function getBigStage(): ActiveQuery
    {
        return $this->hasOne(BigrunMap3::class, ['id' => 'big_stage_id']);
    }

    /**
     * @return ActiveQuery<SalmonEvent3>
     */
    public function getEvent(): ActiveQuery
    {
        return $this->hasOne(SalmonEvent3::class, ['id' => 'event_id']);
    }

    /**
     * @return ActiveQuery<SalmonMap3>
     */
    public function getStage(): ActiveQuery
    {
        return $this->hasOne(SalmonMap3::class, ['id' => 'stage_id']);
    }

    /**
     * @return ActiveQuery<SalmonWaterLevel2>
     */
    public function getTide(): ActiveQuery
    {
        return $this->hasOne(SalmonWaterLevel2::class, ['id' => 'tide_id']);
    }
}
