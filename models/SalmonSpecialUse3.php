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
 * This is the model class for table "salmon_special_use3".
 *
 * @property int $wave_id
 * @property int $special_id
 * @property int $count
 *
 * @property Special3 $special
 * @property SalmonWave3 $wave
 */
final class SalmonSpecialUse3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_special_use3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['wave_id', 'special_id', 'count'], 'required'],
            [['wave_id', 'special_id', 'count'], 'default', 'value' => null],
            [['wave_id', 'special_id', 'count'], 'integer'],
            [['wave_id', 'special_id'], 'unique', 'targetAttribute' => ['wave_id', 'special_id']],
            [['wave_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonWave3::class, 'targetAttribute' => ['wave_id' => 'id']],
            [['special_id'], 'exist', 'skipOnError' => true, 'targetClass' => Special3::class, 'targetAttribute' => ['special_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'wave_id' => 'Wave ID',
            'special_id' => 'Special ID',
            'count' => 'Count',
        ];
    }

    /**
     * @return ActiveQuery<Special3>
     */
    public function getSpecial(): ActiveQuery
    {
        return $this->hasOne(Special3::class, ['id' => 'special_id']);
    }

    /**
     * @return ActiveQuery<SalmonWave3>
     */
    public function getWave(): ActiveQuery
    {
        return $this->hasOne(SalmonWave3::class, ['id' => 'wave_id']);
    }
}
