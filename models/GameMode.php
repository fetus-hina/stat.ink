<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\GameModeJsonTrait;
use app\models\traits\GameModeTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "game_mode".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Rule[] $rules
 */
final class GameMode extends ActiveRecord
{
    use GameModeJsonTrait;
    use GameModeTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'game_mode';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['name'], 'unique'],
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
     * @return ActiveQuery<Rule>
     */
    public function getRules(): ActiveQuery
    {
        return $this->hasMany(Rule::class, ['mode_id' => 'id']);
    }
}
