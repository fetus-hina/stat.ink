<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Rank2JsonTrait;
use app\models\traits\Rank2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "rank2".
 *
 * @property int $id
 * @property int $group_id
 * @property int $rank
 * @property string $key
 * @property string $name
 * @property int $int_base
 *
 * @property Battle2[] $battle2s
 * @property Battle2[] $battle2s0
 * @property BattlePlayer2[] $battlePlayer2s
 * @property RankGroup2 $group
 * @property Knockout2[] $knockout2s
 * @property StatWeapon2Result[] $statWeapon2Results
 */
final class Rank2 extends ActiveRecord
{
    use Rank2JsonTrait;
    use Rank2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'rank2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['group_id', 'rank', 'key', 'name', 'int_base'], 'required'],
            [['group_id', 'rank', 'int_base'], 'default', 'value' => null],
            [['group_id', 'rank', 'int_base'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
            [['rank'], 'unique'],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => RankGroup2::class, 'targetAttribute' => ['group_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'group_id' => 'Group ID',
            'rank' => 'Rank',
            'key' => 'Key',
            'name' => 'Name',
            'int_base' => 'Int Base',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['rank_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s0(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['rank_after_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayer2s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['rank_id' => 'id']);
    }

    /**
     * @return ActiveQuery<RankGroup2>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(RankGroup2::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<Knockout2>
     */
    public function getKnockout2s(): ActiveQuery
    {
        return $this->hasMany(Knockout2::class, ['rank_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['rank_id' => 'id']);
    }
}
