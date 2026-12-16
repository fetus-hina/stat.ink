<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "knockout2".
 *
 * @property int $rule_id
 * @property int $map_id
 * @property int $lobby_id
 * @property int $rank_id
 * @property int $battles
 * @property int $knockouts
 * @property float $avg_game_time
 * @property float $avg_knockout_time
 *
 * @property Lobby2 $lobby
 * @property Map2 $map
 * @property Rank2 $rank
 * @property Rule2 $rule
 */
final class Knockout2 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'knockout2';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['rule_id', 'map_id', 'lobby_id', 'rank_id', 'battles', 'knockouts'], 'required'],
            [['avg_game_time', 'avg_knockout_time'], 'required'],
            [['rule_id', 'map_id', 'lobby_id', 'rank_id', 'battles', 'knockouts'], 'default', 'value' => null],
            [['rule_id', 'map_id', 'lobby_id', 'rank_id', 'battles', 'knockouts'], 'integer'],
            [['avg_game_time', 'avg_knockout_time'], 'number'],
            [['rule_id', 'map_id', 'lobby_id', 'rank_id'], 'unique',
                'targetAttribute' => ['rule_id', 'map_id', 'lobby_id', 'rank_id'],
            ],
            [['lobby_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Lobby2::class,
                'targetAttribute' => ['lobby_id' => 'id'],
            ],
            [['map_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Map2::class,
                'targetAttribute' => ['map_id' => 'id'],
            ],
            [['rank_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rank2::class,
                'targetAttribute' => ['rank_id' => 'id'],
            ],
            [['rule_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Rule2::class,
                'targetAttribute' => ['rule_id' => 'id'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'rule_id' => 'Rule ID',
            'map_id' => 'Map ID',
            'lobby_id' => 'Lobby ID',
            'rank_id' => 'Rank ID',
            'battles' => 'Battles',
            'knockouts' => 'Knockouts',
            'avg_game_time' => 'Avg Game Time',
            'avg_knockout_time' => 'Avg Knockout Time',
        ];
    }

    /**
     * @return ActiveQuery<Lobby2>
     */
    public function getLobby(): ActiveQuery
    {
        return $this->hasOne(Lobby2::class, ['id' => 'lobby_id']);
    }

    /**
     * @return ActiveQuery<Map2>
     */
    public function getMap(): ActiveQuery
    {
        return $this->hasOne(Map2::class, ['id' => 'map_id']);
    }

    /**
     * @return ActiveQuery<Rank2>
     */
    public function getRank(): ActiveQuery
    {
        return $this->hasOne(Rank2::class, ['id' => 'rank_id']);
    }

    /**
     * @return ActiveQuery<Rule2>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule2::class, ['id' => 'rule_id']);
    }
}
