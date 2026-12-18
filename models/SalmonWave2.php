<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonWave2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_wave2".
 *
 * @property int $salmon_id
 * @property int $wave
 * @property int|null $event_id
 * @property int|null $water_id
 * @property int|null $golden_egg_quota
 * @property int|null $golden_egg_appearances
 * @property int|null $golden_egg_delivered
 * @property int|null $power_egg_collected
 *
 * @property SalmonEvent2|null $event
 * @property Salmon2 $salmon
 * @property SalmonWaterLevel2|null $water
 */
final class SalmonWave2 extends ActiveRecord
{
    use SalmonWave2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_wave2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['event_id', 'water_id', 'golden_egg_quota', 'golden_egg_appearances', 'golden_egg_delivered', 'power_egg_collected'], 'default', 'value' => null],
            [['salmon_id', 'wave'], 'required'],
            [['salmon_id', 'wave', 'event_id', 'water_id', 'golden_egg_quota', 'golden_egg_appearances', 'golden_egg_delivered', 'power_egg_collected'], 'default', 'value' => null],
            [['salmon_id', 'wave', 'event_id', 'water_id', 'golden_egg_quota', 'golden_egg_appearances', 'golden_egg_delivered', 'power_egg_collected'], 'integer'],
            [['salmon_id', 'wave'], 'unique', 'targetAttribute' => ['salmon_id', 'wave']],
            [['salmon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Salmon2::class, 'targetAttribute' => ['salmon_id' => 'id']],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonEvent2::class, 'targetAttribute' => ['event_id' => 'id']],
            [['water_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWaterLevel2::class, 'targetAttribute' => ['water_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'salmon_id' => 'Salmon ID',
            'wave' => 'Wave',
            'event_id' => 'Event ID',
            'water_id' => 'Water ID',
            'golden_egg_quota' => 'Golden Egg Quota',
            'golden_egg_appearances' => 'Golden Egg Appearances',
            'golden_egg_delivered' => 'Golden Egg Delivered',
            'power_egg_collected' => 'Power Egg Collected',
        ];
    }

    /**
     * @return ActiveQuery<SalmonEvent2>
     */
    public function getEvent(): ActiveQuery
    {
        return $this->hasOne(SalmonEvent2::class, ['id' => 'event_id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasOne(Salmon2::class, ['id' => 'salmon_id']);
    }

    /**
     * @return ActiveQuery<SalmonWaterLevel2>
     */
    public function getWater(): ActiveQuery
    {
        return $this->hasOne(SalmonWaterLevel2::class, ['id' => 'water_id']);
    }
}
