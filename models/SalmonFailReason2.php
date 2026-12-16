<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonFailReason2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_fail_reason2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $short_name
 * @property string|null $color
 *
 * @property Salmon2[] $salmon2s
 * @property Salmon3[] $salmon3s
 */
final class SalmonFailReason2 extends ActiveRecord
{
    use SalmonFailReason2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_fail_reason2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['short_name', 'color'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 64],
            [['short_name', 'color'], 'string', 'max' => 32],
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
            'short_name' => 'Short Name',
            'color' => 'Color',
        ];
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon2s(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['fail_reason_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon3>
     */
    public function getSalmon3s(): ActiveQuery
    {
        return $this->hasMany(Salmon3::class, ['fail_reason_id' => 'id']);
    }
}
