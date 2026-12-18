<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\CountryTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "country".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property TimezoneCountry[] $timezoneCountries
 * @property Timezone[] $timezones
 */
final class Country extends ActiveRecord
{
    use CountryTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'country';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'name'], 'required'],
            [['key'], 'string', 'max' => 2],
            [['name'], 'string', 'max' => 32],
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
        ];
    }

    /**
     * @return ActiveQuery<TimezoneCountry>
     */
    public function getTimezoneCountries(): ActiveQuery
    {
        return $this->hasMany(TimezoneCountry::class, ['country_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Timezone>
     */
    public function getTimezones(): ActiveQuery
    {
        return $this->hasMany(Timezone::class, ['id' => 'timezone_id'])->viaTable('timezone_country', ['country_id' => 'id']);
    }
}
