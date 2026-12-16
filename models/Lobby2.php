<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\Lobby2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "lobby2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Battle2[] $battle2s
 * @property Knockout2[] $knockout2s
 * @property StatWeapon2Result[] $statWeapon2Results
 */
final class Lobby2 extends ActiveRecord
{
    use Lobby2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'lobby2';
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
     * @return ActiveQuery<Battle2>
     */
    public function getBattle2s(): ActiveQuery
    {
        return $this->hasMany(Battle2::class, ['lobby_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Knockout2>
     */
    public function getKnockout2s(): ActiveQuery
    {
        return $this->hasMany(Knockout2::class, ['lobby_id' => 'id']);
    }

    /**
     * @return ActiveQuery<StatWeapon2Result>
     */
    public function getStatWeapon2Results(): ActiveQuery
    {
        return $this->hasMany(StatWeapon2Result::class, ['lobby_id' => 'id']);
    }
}
