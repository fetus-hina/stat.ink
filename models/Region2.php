<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "region2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Splatfest2[] $fests
 * @property Splatfest2Region[] $splatfest2Regions
 */
final class Region2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'region2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 2],
            [['name'], 'string', 'max' => 63],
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
        ];
    }

    /**
     * @return ActiveQuery<Splatfest2>
     */
    public function getFests(): ActiveQuery
    {
        return $this->hasMany(Splatfest2::class, ['id' => 'fest_id'])
            ->viaTable('splatfest2_region', ['region_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Splatfest2Region>
     */
    public function getSplatfest2Regions(): ActiveQuery
    {
        return $this->hasMany(Splatfest2Region::class, ['region_id' => 'id']);
    }
}
