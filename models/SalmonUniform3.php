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

/**
 * This is the model class for table "salmon_uniform3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $rank
 *
 * @property SalmonPlayer3[] $salmonPlayer3s
 * @property SalmonUniform3Alias[] $salmonUniform3Aliases
 */
final class SalmonUniform3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_uniform3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'rank'], 'required'],
            [['rank'], 'default', 'value' => null],
            [['rank'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
            [['rank'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'rank' => 'Rank',
        ];
    }

    /**
     * @return ActiveQuery<SalmonPlayer3>
     */
    public function getSalmonPlayer3s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer3::class, ['uniform_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonUniform3Alias>
     */
    public function getSalmonUniform3Aliases(): ActiveQuery
    {
        return $this->hasMany(SalmonUniform3Alias::class, ['uniform_id' => 'id']);
    }
}
