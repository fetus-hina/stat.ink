<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\RankGroup2JsonTrait;
use app\models\traits\RankGroup2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "rank_group2".
 *
 * @property int $id
 * @property int $rank
 * @property string $key
 * @property string $name
 *
 * @property Rank2[] $rank2s
 * @property StatWeapon2KdWinRate[] $statWeapon2KdWinRates
 */
final class RankGroup2 extends ActiveRecord
{
    use RankGroup2JsonTrait;
    use RankGroup2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'rank_group2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rank', 'key', 'name'], 'required'],
            [['rank'], 'default', 'value' => null],
            [['rank'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['rank'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'rank' => 'Rank',
            'key' => 'Key',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Rank2>
     */
    public function getRank2s(): ActiveQuery
    {
        return $this->hasMany(Rank2::class, ['group_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2KdWinRate>
     */
    public function getStatWeapon2KdWinRates(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2KdWinRate::class, ['rank_group_id' => 'id']);
    }
}
