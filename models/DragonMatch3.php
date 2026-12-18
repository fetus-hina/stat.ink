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
 * This is the model class for table "dragon_match3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property Battle3[] $battle3s
 * @property DragonMatch3Alias[] $dragonMatch3Aliases
 */
final class DragonMatch3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'dragon_match3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 63],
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
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['fest_dragon_id' => 'id']);
    }

    /**
     * @return ActiveQuery<DragonMatch3Alias>
     */
    public function getDragonMatch3Aliases(): ActiveQuery
    {
        return $this->hasMany(DragonMatch3Alias::class, ['dragon_id' => 'id']);
    }
}
