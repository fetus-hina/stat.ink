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
 * This is the model class for table "subweapon3_alias".
 *
 * @property int $id
 * @property int $subweapon_id
 * @property string $key
 *
 * @property Subweapon3 $subweapon
 */
final class Subweapon3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'subweapon3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['subweapon_id', 'key'], 'required'],
            [['subweapon_id'], 'default', 'value' => null],
            [['subweapon_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['subweapon_id', 'key'], 'unique', 'targetAttribute' => ['subweapon_id', 'key']],
            [['subweapon_id'], 'exist', 'skipOnError' => true, 'targetClass' => Subweapon3::class, 'targetAttribute' => ['subweapon_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'subweapon_id' => 'Subweapon ID',
            'key' => 'Key',
        ];
    }

    /**
     * @return ActiveQuery<Subweapon3>
     */
    public function getSubweapon(): ActiveQuery
    {
        return $this->hasOne(Subweapon3::class, ['id' => 'subweapon_id']);
    }
}
