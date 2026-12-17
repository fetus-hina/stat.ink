<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GenderJsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "gender".
 *
 * @property int $id
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property BattlePlayer2[] $battlePlayer2s
 * @property Battle[] $battles
 * @property FestTitleGender[] $festTitleGenders
 * @property SalmonPlayer2[] $salmonPlayer2s
 * @property FestTitle[] $titles
 */
final class Gender extends ActiveRecord
{
    use GenderJsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'gender';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['name'], 'string', 'max' => 16],
            [['name'], 'unique'],
            [['id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['gender_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayer2s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['gender_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['gender_id' => 'id']);
    }

    /**
     * @return ActiveQuery<FestTitleGender>
     */
    public function getFestTitleGenders(): ActiveQuery
    {
        return $this->hasMany(FestTitleGender::class, ['gender_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getSalmonPlayer2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer2::class, ['gender_id' => 'id']);
    }

    /**
     * @return ActiveQuery<FestTitle>
     */
    public function getTitles(): ActiveQuery
    {
        return $this->hasMany(FestTitle::class, ['id' => 'title_id'])->viaTable('fest_title_gender', ['gender_id' => 'id']);
    }
}
