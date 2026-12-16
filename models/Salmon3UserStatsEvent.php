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
 * This is the model class for table "salmon3_user_stats_event".
 *
 * @property int $user_id
 * @property int $map_id
 * @property int $tide_id
 * @property int|null $event_id
 * @property int $waves
 * @property int $cleared
 * @property int $total_quota
 * @property int $total_delivered
 *
 * @property SalmonEvent3|null $event
 * @property SalmonMap3 $map
 * @property SalmonWaterLevel2 $tide
 * @property User $user
 */
final class Salmon3UserStatsEvent extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon3_user_stats_event';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['event_id'], 'default', 'value' => null],
            [['user_id', 'map_id', 'tide_id', 'waves', 'cleared', 'total_quota', 'total_delivered'], 'required'],
            [['user_id', 'map_id', 'tide_id', 'event_id', 'waves', 'cleared', 'total_quota', 'total_delivered'], 'default', 'value' => null],
            [['user_id', 'map_id', 'tide_id', 'event_id', 'waves', 'cleared', 'total_quota', 'total_delivered'], 'integer'],
            [['user_id', 'map_id', 'tide_id'], 'unique', 'targetAttribute' => ['user_id', 'map_id', 'tide_id']],
            [['user_id', 'map_id', 'tide_id', 'event_id'], 'unique', 'targetAttribute' => ['user_id', 'map_id', 'tide_id', 'event_id']],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonEvent3::class, 'targetAttribute' => ['event_id' => 'id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap3::class, 'targetAttribute' => ['map_id' => 'id']],
            [['tide_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWaterLevel2::class, 'targetAttribute' => ['tide_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'map_id' => 'Map ID',
            'tide_id' => 'Tide ID',
            'event_id' => 'Event ID',
            'waves' => 'Waves',
            'cleared' => 'Cleared',
            'total_quota' => 'Total Quota',
            'total_delivered' => 'Total Delivered',
        ];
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
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(SalmonMap3::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<SalmonWaterLevel2>
     */
    public function getTide(): ActiveQuery
    {
        return $this->hasOne(SalmonWaterLevel2::class, ['id' => 'tide_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
