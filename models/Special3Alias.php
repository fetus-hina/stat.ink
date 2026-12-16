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
 * This is the model class for table "special3_alias".
 *
 * @property int $id
 * @property int $special_id
 * @property string $key
 *
 * @property Special3 $special
 */
final class Special3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'special3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['special_id', 'key'], 'required'],
            [['special_id'], 'default', 'value' => null],
            [['special_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['special_id', 'key'], 'unique', 'targetAttribute' => ['special_id', 'key']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special3::class, 'targetAttribute' => ['special_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'special_id' => 'Special ID',
            'key' => 'Key',
        ];
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special3::class, ['id' => 'special_id']);
    }
}
