<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatfest_camp3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Splatfest3[] $fests
 * @property SplatfestTeam3[] $splatfestTeam3s
 */
final class SplatfestCamp3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest_camp3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'key', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 127],
            [['key'], 'unique'],
            [['id'], 'unique'],
        ];
    }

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
     * @return ActiveQuery<Splatfest3>
     */
    public function getFests(): ActiveQuery
    {
        return $this->hasMany(Splatfest3::class, ['id' => 'fest_id'])->viaTable('splatfest_team3', ['camp_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SplatfestTeam3>
     */
    public function getSplatfestTeam3s(): ActiveQuery
    {
        return $this->hasMany(SplatfestTeam3::class, ['camp_id' => 'id']);
    }
}
