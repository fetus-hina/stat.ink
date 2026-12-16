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
 * This is the model class for table "salmon_king3_alias".
 *
 * @property int $id
 * @property string $key
 * @property int $salmonid_id
 *
 * @property SalmonKing3 $salmonid
 */
final class SalmonKing3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_king3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'salmonid_id'], 'required'],
            [['salmonid_id'], 'default', 'value' => null],
            [['salmonid_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['salmonid_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonKing3::class, 'targetAttribute' => ['salmonid_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'salmonid_id' => 'Salmonid ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonKing3>
     */
    public function getSalmonid(): ActiveQuery
    {
        return $this->hasOne(SalmonKing3::class, ['id' => 'salmonid_id']);
    }
}
