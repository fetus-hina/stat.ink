<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Species2JsonTrait;
use app\models\traits\Species2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "species2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property BattlePlayer2[] $battlePlayer2s
 * @property SalmonPlayer2[] $salmonPlayer2s
 */
final class Species2 extends ActiveRecord
{
    use Species2JsonTrait;
    use Species2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'species2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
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
        return $this->hasMany(Battle2::class, ['species_id' => 'id']);
    }

    /**
     * @return ActiveQuery<BattlePlayer2>
     */
    public function getBattlePlayer2s(): ActiveQuery
    {
        return $this->hasMany(BattlePlayer2::class, ['species_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getSalmonPlayer2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer2::class, ['species_id' => 'id']);
    }
}
