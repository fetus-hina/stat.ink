<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonSpecial2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_special2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int|null $splatnet
 * @property int $special_id
 *
 * @property SalmonPlayer2[] $salmonPlayer2s
 * @property Special2 $special
 */
final class SalmonSpecial2 extends ActiveRecord
{
    use SalmonSpecial2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_special2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet'], 'default', 'value' => null],
            [['key', 'name', 'special_id'], 'required'],
            [['splatnet', 'special_id'], 'default', 'value' => null],
            [['splatnet', 'special_id'], 'integer'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special2::class, 'targetAttribute' => ['special_id' => 'id']],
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
            'special_id' => 'Special ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonPlayer2>
     */
    public function getSalmonPlayer2s(): ActiveQuery
    {
        return $this->hasMany(SalmonPlayer2::class, ['special_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Special2>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special2::class, ['id' => 'special_id']);
    }
}
