<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonTitle2JsonTrait;
use app\models\traits\SalmonTitle2Trait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_title2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $splatnet
 *
 * @property Salmon2[] $salmon2s
 * @property Salmon2[] $salmon2s0
 */
final class SalmonTitle2 extends ActiveRecord
{
    use SalmonTitle2JsonTrait;
    use SalmonTitle2Trait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_title2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['splatnet'], 'default', 'value' => null],
            [['splatnet'], 'integer'],
            [['key'], 'string', 'max' => 16],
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
            'name' => 'Name',
            'splatnet' => 'Splatnet',
        ];
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon2s(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['title_before_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Salmon2>
     */
    public function getSalmon2s0(): ActiveQuery
    {
        return $this->hasMany(Salmon2::class, ['title_after_id' => 'id']);
    }
}
