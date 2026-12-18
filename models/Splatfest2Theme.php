<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Splatfest2ThemeTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "splatfest2_theme".
 *
 * @property int $id
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property Battle2[] $battle2s0
 */
final class Splatfest2Theme extends ActiveRecord
{
    use Splatfest2ThemeTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'splatfest2_theme';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 32],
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
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['my_team_fest_theme_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s0(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['his_team_fest_theme_id' => 'id']);
    }
}
