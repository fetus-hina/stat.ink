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
 * This is the model class for table "salmon_wave3".
 *
 * @property int $id
 * @property int $salmon_id
 * @property int $wave
 * @property int|null $tide_id
 * @property int|null $event_id
 * @property int|null $golden_quota
 * @property int|null $golden_delivered
 * @property int|null $golden_appearances
 * @property-read numeric-string|null $danger_rate
 * @property-write float|string|null $danger_rate
 *
 * @property SalmonEvent3|null $event
 * @property Salmon3 $salmon
 * @property SalmonSpecialUse3[] $salmonSpecialUse3s
 * @property Special3[] $specials
 * @property SalmonWaterLevel2|null $tide
 */
final class SalmonWave3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_wave3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['tide_id', 'event_id', 'golden_quota', 'golden_delivered', 'golden_appearances', 'danger_rate'], 'default', 'value' => null],
            [['salmon_id', 'wave'], 'required'],
            [['salmon_id', 'wave', 'tide_id', 'event_id', 'golden_quota', 'golden_delivered', 'golden_appearances'], 'default', 'value' => null],
            [['salmon_id', 'wave', 'tide_id', 'event_id', 'golden_quota', 'golden_delivered', 'golden_appearances'], 'integer'],
            [['danger_rate'], 'number'],
            [['salmon_id', 'wave'], 'unique', 'targetAttribute' => ['salmon_id', 'wave']],
            [['salmon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Salmon3::class, 'targetAttribute' => ['salmon_id' => 'id']],
            [['event_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonEvent3::class, 'targetAttribute' => ['event_id' => 'id']],
            [['tide_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWaterLevel2::class, 'targetAttribute' => ['tide_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'salmon_id' => 'Salmon ID',
            'wave' => 'Wave',
            'tide_id' => 'Tide ID',
            'event_id' => 'Event ID',
            'golden_quota' => 'Golden Quota',
            'golden_delivered' => 'Golden Delivered',
            'golden_appearances' => 'Golden Appearances',
            'danger_rate' => 'Danger Rate',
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
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon(): ActiveQuery
    {
        return $this->hasOne(Salmon3::class, ['id' => 'salmon_id']);
    }

    /**
     * @return ActiveQuery<SalmonSpecialUse3>
     */
    public function getSalmonSpecialUse3s(): ActiveQuery
    {
        return $this->hasMany(SalmonSpecialUse3::class, ['wave_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecials(): ActiveQuery
    {
        return $this->hasMany(Special3::class, ['id' => 'special_id'])->viaTable('salmon_special_use3', ['wave_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonWaterLevel2>
     */
    public function getTide(): ActiveQuery
    {
        return $this->hasOne(SalmonWaterLevel2::class, ['id' => 'tide_id']);
    }
}
