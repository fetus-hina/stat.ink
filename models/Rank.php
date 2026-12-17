<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\RankJsonTrait;
use app\models\traits\RankTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "rank".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $group_id
 * @property int $int_base
 *
 * @property BattlePlayer[] $battlePlayers
 * @property Battle[] $battles
 * @property Battle[] $battles0
 * @property RankGroup $group
 */
final class Rank extends ActiveRecord
{
    use RankJsonTrait;
    use RankTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'rank';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'group_id', 'int_base'], 'required'],
            [['group_id', 'int_base'], 'default', 'value' => null],
            [['group_id', 'int_base'], 'integer'],
            [['key', 'name'], 'string', 'max' => 16],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => RankGroup::class, 'targetAttribute' => ['group_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'group_id' => 'Group ID',
            'int_base' => 'Int Base',
        ];
    }

    /**
     * @return ActiveQuery<BattlePlayer>
     */
    public function getBattlePlayers(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer::class, ['rank_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['rank_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles0(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['rank_after_id' => 'id']);
    }

    /**
     * @return ActiveQuery<RankGroup>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(RankGroup::class, ['id' => 'group_id']);
    }
}
