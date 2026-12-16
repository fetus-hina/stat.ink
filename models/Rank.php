<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\Translator;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function sprintf;

use const SORT_DESC;

/**
 * This is the model class for table "rank".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $group_id
 * @property int $int_base
 *
 * @property Battle[] $battles
 * @property RankGroup $group
 */
final class Rank extends ActiveRecord
{
    use SafeFindOneTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'rank';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'int_base'], 'required'],
            [['key', 'name'], 'string', 'max' => 16],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['int_base'], 'integer'],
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
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['rank_id' => 'id']);
    }

    /**
     * @return ActiveQuery<RankGroup>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(RankGroup::class, ['id' => 'group_id']);
    }

    /**
     * @return array<string, mixed>
     */
    public function toJsonArray(): array
    {
        return [
            'key' => $this->key,
            'zone' => $this->group->toJsonArray(),
            'name' => Translator::translateToAll('app-rank', $this->name),
        ];
    }

    public static function integerToString(?int $intRank): ?string
    {
        if ($intRank === null) {
            return null;
        }

        $rank = static::find()
            ->andWhere(['<=', '{{rank}}.[[int_base]]', $intRank])
            ->orderBy(['int_base' => SORT_DESC])
            ->limit(1)
            ->one();

        if ($rank === null) {
            return null;
        }

        return sprintf(
            '%s %d',
            Yii::t('app-rank', $rank->name),
            $intRank - $rank->int_base,
        );
    }
}
