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
 * This is the model class for table "salmon_title3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $rank
 *
 * @property Salmon3[] $salmon3s
 * @property Salmon3[] $salmon3s0
 * @property SalmonTitle3Alias[] $salmonTitle3Aliases
 * @property UserStatSalmon3[] $userStatSalmon3s
 */
final class SalmonTitle3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_title3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rank'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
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
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['title_before_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s0(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['title_after_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SalmonTitle3Alias>
     */
    public function getSalmonTitle3Aliases(): ActiveQuery
    {
        return $this->hasMany(SalmonTitle3Alias::class, ['title_id' => 'id']);
    }

    /**
     * @return ActiveQuery<UserStatSalmon3>
     */
    public function getUserStatSalmon3s(): ActiveQuery
    {
        return $this->hasMany(UserStatSalmon3::class, ['peak_title_id' => 'id']);
    }
}
