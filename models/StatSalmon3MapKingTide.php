<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "stat_salmon3_map_king_tide".
 *
 * @property int|null $map_id
 * @property int|null $big_map_id
 * @property int $king_id
 * @property int $tide_id
 * @property int $jobs
 * @property int $cleared
 *
 * @property BigrunMap3|null $bigMap
 * @property SalmonKing3 $king
 * @property SalmonMap3|null $map
 * @property SalmonWaterLevel2 $tide
 */
final class StatSalmon3MapKingTide extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_salmon3_map_king_tide';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['map_id', 'big_map_id'], 'default', 'value' => null],
            [['map_id', 'big_map_id', 'king_id', 'tide_id', 'jobs', 'cleared'], 'default', 'value' => null],
            [['map_id', 'big_map_id', 'king_id', 'tide_id', 'jobs', 'cleared'], 'integer'],
            [['king_id', 'tide_id', 'jobs', 'cleared'], 'required'],
            [['map_id', 'big_map_id', 'king_id', 'tide_id'], 'unique', 'targetAttribute' => ['map_id', 'big_map_id', 'king_id', 'tide_id']],
            [['big_map_id'], 'exist', 'skipOnError' => true, 'targetClass' => BigrunMap3::class, 'targetAttribute' => ['big_map_id' => 'id']],
            [['king_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonKing3::class, 'targetAttribute' => ['king_id' => 'id']],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonMap3::class, 'targetAttribute' => ['map_id' => 'id']],
            [['tide_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWaterLevel2::class, 'targetAttribute' => ['tide_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'map_id' => 'Map ID',
            'big_map_id' => 'Big Map ID',
            'king_id' => 'King ID',
            'tide_id' => 'Tide ID',
            'jobs' => 'Jobs',
            'cleared' => 'Cleared',
        ];
    }

    /**
     * @return ActiveQuery<BigrunMap3>
     */
    public function getBigMap(): ActiveQuery
    {
        return $this->hasOne(BigrunMap3::class, ['id' => 'big_map_id']);
    }

    /**
     * @return ActiveQuery<SalmonKing3>
     */
    public function getKing(): ActiveQuery
    {
        return $this->hasOne(SalmonKing3::class, ['id' => 'king_id']);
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
}
