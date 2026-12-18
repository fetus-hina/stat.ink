<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\RankGroupJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "rank_group".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Rank[] $ranks
 */
final class RankGroup extends ActiveRecord
{
    use RankGroupJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'rank_group';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key', 'name'], 'string', 'max' => 16],
            [['key'], 'unique'],
            [['name'], 'unique'],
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
     * @return ActiveQuery<Rank>
     */
    public function getRanks(): ActiveQuery
    {
        return $this->hasMany(Rank::class, ['group_id' => 'id']);
    }
}
