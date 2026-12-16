<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "shifty_map2".
 *
 * @property int $id
 * @property string $period_range
 * @property string $range_hint
 * @property int $map_id
 *
 * @property Map2 $map
 */
final class ShiftyMap2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'shifty_map2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['period_range', 'range_hint', 'map_id'], 'required'],
            [['period_range', 'range_hint'], 'string'],
            [['map_id'], 'default', 'value' => null],
            [['map_id'], 'integer'],
            [['map_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Map2::class,
                'targetAttribute' => ['map_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'period_range' => 'Period Range',
            'range_hint' => 'Range Hint',
            'map_id' => 'Map ID',
        ];
    }

    /**
     * @return ActiveQuery<Map2>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map2::class, ['id' => 'map_id']);
    }
}
