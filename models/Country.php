<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function ord;
use function strlen;
use function strtoupper;
use function substr;

/**
 * This is the model class for table "country".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 *
 * @property TimezoneCountry[] $timezoneCountries
 * @property Timezone[] $timezones
 * @property-read int[]|null $regionalIndicatorSymbols
 */
final class Country extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'country';
    }

    /**
     * @inheritdoc
     */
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

    /**
     * @inheritdoc
     */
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
        return $this->hasMany(Timezone::class, ['id' => 'timezone_id'])
            ->viaTable('timezone_country', ['country_id' => 'id']);
    }

    /**
     * @return int[]|null
     */
    public function getRegionalIndicatorSymbols(): ?array
    {
        if (strlen($this->key) !== 2) {
            return null;
        }

        $results = [];
        for ($i = 0; $i < 2; ++$i) {
            $c = strtoupper(substr($this->key, $i, 1));
            if ($c < 'A' || $c > 'Z') {
                return null;
            }
            $results[] = 0x1f1e6 + ord($c) - ord('A');
        }
        return $results;
    }
}
