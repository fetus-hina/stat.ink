<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\SalmonSchedule2Query;
use app\models\traits\SalmonSchedule2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "salmon_schedule2".
 *
 * @property int $id
 * @property int $map_id
 * @property-read string $start_at
 * @property-write string|ExpressionInterface $start_at
 * @property-read string $end_at
 * @property-write string|ExpressionInterface $end_at
 *
 * @property SalmonMap2 $map
 * @property SalmonWeapon2[] $salmonWeapon2s
 */
final class SalmonSchedule2 extends ActiveRecord
{
    use SalmonSchedule2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_schedule2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['map_id', 'start_at', 'end_at'], 'required'],
            [['map_id'], 'default', 'value' => null],
            [['map_id'], 'integer'],
            [['start_at', 'end_at'], 'safe'],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap2::class, 'targetAttribute' => ['map_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'map_id' => 'Map ID',
            'start_at' => 'Start At',
            'end_at' => 'End At',
        ];
    }

    /**
     * @return ActiveQuery<SalmonMap2>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(SalmonMap2::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<SalmonWeapon2>
     */
    public function getSalmonWeapon2s(): ActiveQuery
    {
        return $this->hasMany(SalmonWeapon2::class, ['schedule_id' => 'id']);
    }

    #[Override]
    public static function find(): SalmonSchedule2Query
    {
        return new SalmonSchedule2Query(self::class);
    }
}
