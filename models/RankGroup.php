<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\components\helpers\Translator;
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
    #[Override]
    public static function tableName(): string
    {
        return 'rank_group';
    }

    /**
     * @inheritdoc
     */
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

    /**
     * @inheritdoc
     */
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
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'name' => Translator::translateToAll('app-rank', $this->name),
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
