<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SalmonEvent2JsonTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_event2".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $splatnet
 *
 * @property SalmonWave2[] $salmonWave2s
 */
final class SalmonEvent2 extends ActiveRecord
{
    use SalmonEvent2JsonTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'salmon_event2';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['splatnet'], 'default', 'value' => null],
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 16],
            [['name'], 'string', 'max' => 64],
            [['splatnet'], 'string', 'max' => 32],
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
     * @return ActiveQuery<SalmonWave2>
     */
    public function getSalmonWave2s(): ActiveQuery
    {
        return $this->hasMany(SalmonWave2::class, ['event_id' => 'id']);
    }
}
