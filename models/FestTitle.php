<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\FestTitleJsonTrait;
use app\models\traits\FestTitleTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "fest_title".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property Battle2[] $battle2s0
 * @property BattlePlayer2[] $battlePlayer2s
 * @property Battle[] $battles
 * @property Battle[] $battles0
 * @property FestTitleGender[] $festTitleGenders
 * @property Gender[] $genders
 */
final class FestTitle extends ActiveRecord
{
    use FestTitleJsonTrait;
    use FestTitleTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'fest_title';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'key', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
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
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['fest_title_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s0(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['fest_title_after_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayer2s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['fest_title_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['fest_title_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle>
     */
    public function getBattles0(): ActiveQuery
    {
        return $this->hasMany(Battle::class, ['fest_title_after_id' => 'id']);
    }

    /**
     * @return ActiveQuery<FestTitleGender>
     */
    public function getFestTitleGenders(): ActiveQuery
    {
        return $this->hasMany(FestTitleGender::class, ['title_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGenders(): ActiveQuery
    {
        return $this->hasMany(Gender::class, ['id' => 'gender_id'])->viaTable('fest_title_gender', ['title_id' => 'id']);
    }
}
