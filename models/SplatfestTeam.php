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
    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'splatfest_team';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['fest_id', 'team_id', 'name'], 'required'],
            [['fest_id', 'team_id', 'color_hue'], 'integer'],
            [['name'], 'string', 'max' => 32],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'fest_id' => 'Fest ID',
            'team_id' => 'Team ID',
            'name' => 'Name',
            'color_hue' => 'Color Hue',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getFest()
    {
        return $this->hasOne(Splatfest::class, ['id' => 'fest_id']);
    }

    /**
     * @return ActiveQuery
     */
    public function getTeam()
    {
        return $this->hasOne(Team::class, ['id' => 'team_id']);
    }
}
