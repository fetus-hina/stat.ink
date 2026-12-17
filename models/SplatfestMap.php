<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatfest_map".
 *
 * @property int $id
 * @property int $splatfest_id
 * @property int $map_id
 *
 * @property Map $map
 * @property Splatfest $splatfest
 */
final class SplatfestMap extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest_map';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatfest_id', 'map_id'], 'required'],
            [['splatfest_id', 'map_id'], 'default', 'value' => null],
            [['splatfest_id', 'map_id'], 'integer'],
            [['map_id'], 'exist', 'skipOnError' => true, 'targetClass' => Map::class, 'targetAttribute' => ['map_id' => 'id']],
            [['splatfest_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest::class, 'targetAttribute' => ['splatfest_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'splatfest_id' => 'Splatfest ID',
            'map_id' => 'Map ID',
        ];
    }

    /**
     * @return ActiveQuery<Map>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<Splatfest>
     */
    public function getSplatfest(): ActiveQuery
    {
        return $this->hasOne(Splatfest::class, ['id' => 'splatfest_id']);
    }
}
