<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "medal_canonical3".
 *
 * @property int $id
 * @property string $key
 * @property bool $gold
 * @property string $name
 *
 * @property Medal3[] $medal3s
 */
final class MedalCanonical3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'medal_canonical3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'gold', 'name'], 'required'],
            [['gold'], 'boolean'],
            [['key'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
            [['key'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'gold' => 'Gold',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Medal3>
     */
    public function getMedal3s(): ActiveQuery
    {
        return $this->hasMany(Medal3::class, ['canonical_id' => 'id']);
    }
}
