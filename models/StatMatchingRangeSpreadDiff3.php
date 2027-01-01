<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "stat_matching_range_spread_diff3".
 *
 * @property int $season_id
 * @property int $lobby_id
 * @property int $x_power_class
 * @property int $rule_id
 * @property-read numeric-string $spread_diff
 * @property-write float|string $spread_diff
 * @property int $battles
 * @property int|null $wider_wins
 * @property-read string $created_at
 * @property-write string|ExpressionInterface $created_at
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property Lobby3 $lobby
 * @property Rule3 $rule
 * @property Season3 $season
 */
final class StatMatchingRangeSpreadDiff3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'stat_matching_range_spread_diff3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['wider_wins'], 'default', 'value' => null],
            [['season_id', 'lobby_id', 'x_power_class', 'rule_id', 'spread_diff', 'battles', 'created_at', 'updated_at'], 'required'],
            [['season_id', 'lobby_id', 'x_power_class', 'rule_id', 'battles', 'wider_wins'], 'default', 'value' => null],
            [['season_id', 'lobby_id', 'x_power_class', 'rule_id', 'battles', 'wider_wins'], 'integer'],
            [['spread_diff'], 'number'],
            [['created_at', 'updated_at'], 'safe'],
            [['season_id', 'lobby_id', 'x_power_class', 'rule_id', 'spread_diff'], 'unique', 'targetAttribute' => ['season_id', 'lobby_id', 'x_power_class', 'rule_id', 'spread_diff']],
            [['lobby_id'], 'exist', 'skipOnError' => true, 'targetClass' => Lobby3::class, 'targetAttribute' => ['lobby_id' => 'id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['season_id'], 'exist', 'skipOnError' => true, 'targetClass' => Season3::class, 'targetAttribute' => ['season_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'season_id' => 'Season ID',
            'lobby_id' => 'Lobby ID',
            'x_power_class' => 'X Power Class',
            'rule_id' => 'Rule ID',
            'spread_diff' => 'Spread Diff',
            'battles' => 'Battles',
            'wider_wins' => 'Wider Wins',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<Lobby3>
     */
    public function getLobby(): ActiveQuery
    {
        return $this->hasOne(Lobby3::class, ['id' => 'lobby_id']);
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule3::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<Season3>
     */
    public function getSeason(): ActiveQuery
    {
        return $this->hasOne(Season3::class, ['id' => 'season_id']);
    }
}
