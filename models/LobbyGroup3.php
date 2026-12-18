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
 * This is the model class for table "lobby_group3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $rank
 * @property int $importance
 *
 * @property Lobby3[] $lobby3s
 */
final class LobbyGroup3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'lobby_group3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name', 'rank', 'importance'], 'required'],
            [['rank', 'importance'], 'default', 'value' => null],
            [['rank', 'importance'], 'integer'],
            [['key', 'name'], 'string', 'max' => 32],
            [['importance'], 'unique'],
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
            'importance' => 'Importance',
        ];
    }

    /**
     * @return ActiveQuery<Lobby3>
     */
    public function getLobby3s(): ActiveQuery
    {
        return $this->hasMany(Lobby3::class, ['group_id' => 'id']);
    }
}
