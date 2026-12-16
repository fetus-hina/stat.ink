<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "timezone_country".
 *
 * @property int $timezone_id
 * @property int $country_id
 *
 * @property Country $country
 * @property Timezone $timezone
 */
final class TimezoneCountry extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'timezone_country';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['timezone_id', 'country_id'], 'required'],
            [['timezone_id', 'country_id'], 'default', 'value' => null],
            [['timezone_id', 'country_id'], 'integer'],
            [['timezone_id', 'country_id'], 'unique',
                'targetAttribute' => ['timezone_id', 'country_id'],
            ],
            [['country_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Country::class,
                'targetAttribute' => ['country_id' => 'id'],
            ],
            [['timezone_id'], 'exist',
                'skipOnError' => true,
                'targetClass' => Timezone::class,
                'targetAttribute' => ['timezone_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'timezone_id' => 'Timezone ID',
            'country_id' => 'Country ID',
        ];
    }

    /**
     * @return ActiveQuery<Country>
     */
    public function getCountry(): ActiveQuery
    {
        return $this->hasOne(Country::class, ['id' => 'country_id']);
    }

    /**
     * @return ActiveQuery<Timezone>
     */
    public function getTimezone(): ActiveQuery
    {
        return $this->hasOne(Timezone::class, ['id' => 'timezone_id']);
    }
}
