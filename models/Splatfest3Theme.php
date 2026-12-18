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
 * This is the model class for table "splatfest3_theme".
 *
 * @property int $id
 * @property string $name
 *
 * @property Battle3[] $battle3s
 * @property Battle3[] $battle3s0
 * @property Battle3[] $battle3s1
 */
final class Splatfest3Theme extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'splatfest3_theme';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 64],
            [['name'], 'unique'],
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
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['our_team_theme_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s0(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['their_team_theme_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s1(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['third_team_theme_id' => 'id']);
    }
}
