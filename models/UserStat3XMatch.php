<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\ExpressionInterface;

/**
 * This is the model class for table "user_stat3_x_match".
 *
 * @property int $user_id
 * @property int $rule_id
 * @property int $battles
 * @property int $agg_battles
 * @property int $agg_seconds
 * @property int $wins
 * @property int $kills
 * @property int $assists
 * @property int $deaths
 * @property int $specials
 * @property int $inked
 * @property int $max_inked
 * @property-read numeric-string|null $peak_x_power
 * @property-write float|string|null $peak_x_power
 * @property-read string|null $peak_season
 * @property-write string|ExpressionInterface|null $peak_season
 * @property-read numeric-string|null $current_x_power
 * @property-write float|string|null $current_x_power
 * @property-read string|null $current_season
 * @property-write string|ExpressionInterface|null $current_season
 * @property-read string $updated_at
 * @property-write string|ExpressionInterface $updated_at
 *
 * @property Rule3 $rule
 * @property User $user
 */
final class UserStat3XMatch extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'user_stat3_x_match';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['peak_x_power', 'peak_season', 'current_x_power', 'current_season'], 'default', 'value' => null],
            [['user_id', 'rule_id', 'battles', 'agg_battles', 'agg_seconds', 'wins', 'kills', 'assists', 'deaths', 'specials', 'inked', 'max_inked', 'updated_at'], 'required'],
            [['user_id', 'rule_id', 'battles', 'agg_battles', 'agg_seconds', 'wins', 'kills', 'assists', 'deaths', 'specials', 'inked', 'max_inked'], 'default', 'value' => null],
            [['user_id', 'rule_id', 'battles', 'agg_battles', 'agg_seconds', 'wins', 'kills', 'assists', 'deaths', 'specials', 'inked', 'max_inked'], 'integer'],
            [['peak_x_power', 'current_x_power'], 'number'],
            [['peak_season', 'current_season', 'updated_at'], 'safe'],
            [['user_id', 'rule_id'], 'unique', 'targetAttribute' => ['user_id', 'rule_id']],
            [['rule_id'], 'exist', 'skipOnError' => true, 'targetClass' => Rule3::class, 'targetAttribute' => ['rule_id' => 'id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'user_id' => 'User ID',
            'rule_id' => 'Rule ID',
            'battles' => 'Battles',
            'agg_battles' => 'Agg Battles',
            'agg_seconds' => 'Agg Seconds',
            'wins' => 'Wins',
            'kills' => 'Kills',
            'assists' => 'Assists',
            'deaths' => 'Deaths',
            'specials' => 'Specials',
            'inked' => 'Inked',
            'max_inked' => 'Max Inked',
            'peak_x_power' => 'Peak X Power',
            'peak_season' => 'Peak Season',
            'current_x_power' => 'Current X Power',
            'current_season' => 'Current Season',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * @return ActiveQuery<Rule3>
     */
    public function getRule(): ActiveQuery
    {
        return $this->hasOne(Rule3::class, ['id' => 'rule_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
