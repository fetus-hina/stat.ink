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
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "bigrun_map3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $short_name
 * @property int|null $area
 * @property-read string|null $release_at
 * @property-write string|ExpressionInterface|null $release_at
 * @property bool $bigrun
 *
 * @property BigrunMap3Alias[] $bigrunMap3Aliases
 * @property Salmon3[] $salmon3s
 * @property SalmonSchedule3[] $salmonSchedule3s
 * @property StatSalmon3MapKingTide[] $statSalmon3MapKingTides
 * @property StatSalmon3MapKing[] $statSalmon3MapKings
 * @property StatSalmon3TideEvent[] $statSalmon3TideEvents
 */
final class BigrunMap3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'bigrun_map3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['area', 'release_at'], 'default', 'value' => null],
            [['bigrun'], 'default', 'value' => 1],
            [['key', 'name', 'short_name'], 'required'],
            [['area'], 'default', 'value' => null],
            [['area'], 'integer'],
            [['release_at'], 'safe'],
            [['bigrun'], 'boolean'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 48],
            [['short_name'], 'string', 'max' => 16],
            [['key'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'short_name' => 'Short Name',
            'area' => 'Area',
            'release_at' => 'Release At',
            'bigrun' => 'Bigrun',
        ];
    }

    /**
     * @return ActiveQuery<BigrunMap3Alias>
     */
    public function getBigrunMap3Aliases(): ActiveQuery
    {
        return $this->hasMany(BigrunMap3Alias::class, ['map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['big_stage_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonSchedule3>
     */
    public function getSalmonSchedule3s(): ActiveQuery
    {
        return $this->hasMany(SalmonSchedule3::class, ['big_map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3MapKingTide>
     */
    public function getStatSalmon3MapKingTides(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3MapKingTide::class, ['big_map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3MapKing>
     */
    public function getStatSalmon3MapKings(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3MapKing::class, ['big_map_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatSalmon3TideEvent>
     */
    public function getStatSalmon3TideEvents(): ActiveQuery
    {
        return $this->hasMany(StatSalmon3TideEvent::class, ['big_stage_id' => 'id']);
    }
}
