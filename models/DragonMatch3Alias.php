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
 * This is the model class for table "dragon_match3_alias".
 *
 * @property int $id
 * @property int $dragon_id
 * @property string $key
 *
 * @property DragonMatch3 $dragon
 */
final class DragonMatch3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'dragon_match3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['dragon_id', 'key'], 'required'],
            [['dragon_id'], 'default', 'value' => null],
            [['dragon_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['dragon_id'], 'exist', 'skipOnError' => true, 'targetClass' => DragonMatch3::class, 'targetAttribute' => ['dragon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'dragon_id' => 'Dragon ID',
            'key' => 'Key',
        ];
    }

    /**
     * @return ActiveQuery<DragonMatch3>
     */
    public function getDragon(): ActiveQuery
    {
        return $this->hasOne(DragonMatch3::class, ['id' => 'dragon_id']);
    }
}
