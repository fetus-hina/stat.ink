<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Splatfest2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatfest2".
 *
 * @property int $id
 * @property string $name_a
 * @property string $name_b
 * @property string $term
 * @property string $query_term
 *
 * @property Region2[] $regions
 * @property Splatfest2Region[] $splatfest2Regions
 */
final class Splatfest2 extends ActiveRecord
{
    use Splatfest2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'splatfest2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name_a', 'name_b', 'term', 'query_term'], 'required'],
            [['term', 'query_term'], 'string'],
            [['name_a', 'name_b'], 'string', 'max' => 63],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name_a' => 'Name A',
            'name_b' => 'Name B',
            'term' => 'Term',
            'query_term' => 'Query Term',
        ];
    }

    /**
     * @return ActiveQuery<Region2>
     */
    public function getRegions(): ActiveQuery
    {
        return $this->hasMany(Region2::class, ['id' => 'region_id'])->viaTable('splatfest2_region', ['fest_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Splatfest2Region>
     */
    public function getSplatfest2Regions(): ActiveQuery
    {
        return $this->hasMany(Splatfest2Region::class, ['fest_id' => 'id']);
    }
}
