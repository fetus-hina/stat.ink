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
 * This is the model class for table "salmon3_user_stats_golden_egg".
 *
 * @property int $user_id
 * @property int $map_id
 * @property int $shifts
 * @property float|null $average_team
 * @property float|null $stddev_team
 * @property int|null $histogram_width_team
 * @property float|null $average_individual
 * @property float|null $stddev_individual
 * @property int|null $histogram_width_individual
 * @property int|null $min_team
 * @property-read numeric-string|null $q1_team
 * @property-write float|string|null $q1_team
 * @property-read numeric-string|null $q2_team
 * @property-write float|string|null $q2_team
 * @property-read numeric-string|null $q3_team
 * @property-write float|string|null $q3_team
 * @property int|null $max_team
 * @property int|null $mode_team
 * @property int|null $min_individual
 * @property-read numeric-string|null $q1_individual
 * @property-write float|string|null $q1_individual
 * @property-read numeric-string|null $q2_individual
 * @property-write float|string|null $q2_individual
 * @property-read numeric-string|null $q3_individual
 * @property-write float|string|null $q3_individual
 * @property int|null $max_individual
 * @property int|null $mode_individual
 *
 * @property SalmonMap3 $map
 * @property User $user
 */
final class Salmon3UserStatsGoldenEgg extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon3_user_stats_golden_egg';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['average_team', 'stddev_team', 'histogram_width_team', 'average_individual', 'stddev_individual', 'histogram_width_individual', 'min_team', 'q1_team', 'q2_team', 'q3_team', 'max_team', 'mode_team', 'min_individual', 'q1_individual', 'q2_individual', 'q3_individual', 'max_individual', 'mode_individual'], 'default', 'value' => null],
            [['user_id', 'map_id', 'shifts'], 'required'],
            [['user_id', 'map_id', 'shifts', 'histogram_width_team', 'histogram_width_individual', 'min_team', 'max_team', 'mode_team', 'min_individual', 'max_individual', 'mode_individual'], 'default', 'value' => null],
            [['user_id', 'map_id', 'shifts', 'histogram_width_team', 'histogram_width_individual', 'min_team', 'max_team', 'mode_team', 'min_individual', 'max_individual', 'mode_individual'], 'integer'],
            [['average_team', 'stddev_team', 'average_individual', 'stddev_individual', 'q1_team', 'q2_team', 'q3_team', 'q1_individual', 'q2_individual', 'q3_individual'], 'number'],
            [['user_id', 'map_id'], 'unique', 'targetAttribute' => ['user_id', 'map_id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap3::class, 'targetAttribute' => ['map_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'map_id' => 'Map ID',
            'shifts' => 'Shifts',
            'average_team' => 'Average Team',
            'stddev_team' => 'Stddev Team',
            'histogram_width_team' => 'Histogram Width Team',
            'average_individual' => 'Average Individual',
            'stddev_individual' => 'Stddev Individual',
            'histogram_width_individual' => 'Histogram Width Individual',
            'min_team' => 'Min Team',
            'q1_team' => 'Q1 Team',
            'q2_team' => 'Q2 Team',
            'q3_team' => 'Q3 Team',
            'max_team' => 'Max Team',
            'mode_team' => 'Mode Team',
            'min_individual' => 'Min Individual',
            'q1_individual' => 'Q1 Individual',
            'q2_individual' => 'Q2 Individual',
            'q3_individual' => 'Q3 Individual',
            'max_individual' => 'Max Individual',
            'mode_individual' => 'Mode Individual',
        ];
    }

    /**
     * @return ActiveQuery<SalmonMap3>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(SalmonMap3::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
