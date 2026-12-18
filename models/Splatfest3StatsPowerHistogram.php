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
 * This is the model class for table "splatfest3_stats_power_histogram".
 *
 * @property int $splatfest_id
 * @property int $class_value
 * @property int $battles
 *
 * @property Splatfest3 $splatfest
 */
final class Splatfest3StatsPowerHistogram extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest3_stats_power_histogram';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatfest_id', 'class_value', 'battles'], 'required'],
            [['splatfest_id', 'class_value', 'battles'], 'default', 'value' => null],
            [['splatfest_id', 'class_value', 'battles'], 'integer'],
            [['splatfest_id', 'class_value'], 'unique', 'targetAttribute' => ['splatfest_id', 'class_value']],
            [['splatfest_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest3::class, 'targetAttribute' => ['splatfest_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'splatfest_id' => 'Splatfest ID',
            'class_value' => 'Class Value',
            'battles' => 'Battles',
        ];
    }

    /**
     * @return ActiveQuery<Splatfest3>
     */
    public function getSplatfest(): ActiveQuery
    {
        return $this->hasOne(Splatfest3::class, ['id' => 'splatfest_id']);
    }
}
