<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatfest_team".
 *
 * @property int $fest_id
 * @property int $team_id
 * @property string $name
 * @property int|null $color_hue
 *
 * @property Splatfest $fest
 * @property Team $team
 */
final class SplatfestTeam extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest_team';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['color_hue'], 'default', 'value' => null],
            [['fest_id', 'team_id', 'name'], 'required'],
            [['fest_id', 'team_id', 'color_hue'], 'default', 'value' => null],
            [['fest_id', 'team_id', 'color_hue'], 'integer'],
            [['name'], 'string', 'max' => 32],
            [['fest_id', 'team_id'], 'unique', 'targetAttribute' => ['fest_id', 'team_id']],
            [['fest_id'], 'exist', 'skipOnError' => true, 'targetClass' => Splatfest::class, 'targetAttribute' => ['fest_id' => 'id']],
            [['team_id'], 'exist', 'skipOnError' => true, 'targetClass' => Team::class, 'targetAttribute' => ['team_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'fest_id' => 'Fest ID',
            'team_id' => 'Team ID',
            'name' => 'Name',
            'color_hue' => 'Color Hue',
        ];
    }

    /**
     * @return ActiveQuery<Splatfest>
     */
    public function getFest(): ActiveQuery
    {
        return $this->hasOne(Splatfest::class, ['id' => 'fest_id']);
    }

    /**
     * @return ActiveQuery<Team>
     */
    public function getTeam(): ActiveQuery
    {
        return $this->hasOne(Team::class, ['id' => 'team_id']);
    }
}
