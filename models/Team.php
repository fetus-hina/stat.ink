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
 * This is the model class for table "team".
 *
 * @property int $id
 * @property string $name
 * @property string $leader
 *
 * @property SplatfestTeam[] $splatfestTeams
 * @property Splatfest[] $fests
 */
final class Team extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'team';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name', 'leader'], 'required'],
            [['id'], 'integer'],
            [['name', 'leader'], 'string', 'max' => 8],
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
            'name' => 'Name',
            'leader' => 'Leader',
        ];
    }

    /**
     * @return ActiveQuery<SplatfestTeam>
     */
    public function getSplatfestTeams(): ActiveQuery
    {
        return $this->hasMany(SplatfestTeam::class, ['team_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Splatfest>
     */
    public function getFests(): ActiveQuery
    {
        return $this->hasMany(Splatfest::class, ['id' => 'fest_id'])
            ->viaTable('splatfest_team', ['team_id' => 'id']);
    }
}
