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
 * This is the model class for table "salmon_uniform3_alias".
 *
 * @property int $id
 * @property int $uniform_id
 * @property string $key
 *
 * @property SalmonUniform3 $uniform
 */
final class SalmonUniform3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_uniform3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['uniform_id', 'key'], 'required'],
            [['uniform_id'], 'default', 'value' => null],
            [['uniform_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['uniform_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonUniform3::class, 'targetAttribute' => ['uniform_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'uniform_id' => 'Uniform ID',
            'key' => 'Key',
        ];
    }

    /**
     * @return ActiveQuery<SalmonUniform3>
     */
    public function getUniform(): ActiveQuery
    {
        return $this->hasOne(SalmonUniform3::class, ['id' => 'uniform_id']);
    }
}
