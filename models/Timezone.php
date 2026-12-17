<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\TimezoneTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "timezone".
 *
 * @property int $id
 * @property string $identifier
 * @property string $name
 * @property int|null $order
 * @property int $region_id
 * @property int $group_id
 *
 * @property Country[] $countries
 * @property TimezoneGroup $group
 * @property Region $region
 * @property TimezoneCountry[] $timezoneCountries
 */
final class Timezone extends ActiveRecord
{
    use TimezoneTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'timezone';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['order'], 'default', 'value' => null],
            [['identifier', 'name', 'region_id', 'group_id'], 'required'],
            [['order', 'region_id', 'group_id'], 'default', 'value' => null],
            [['order', 'region_id', 'group_id'], 'integer'],
            [['identifier'], 'string', 'max' => 32],
            [['name'], 'string', 'max' => 64],
            [['identifier'], 'unique'],
            [['name'], 'unique'],
            [['order'], 'unique'],
            [['region_id'], 'exist', 'skipOnError' => true, 'targetClass' => Region::class, 'targetAttribute' => ['region_id' => 'id']],
            [['group_id'], 'exist', 'skipOnError' => true, 'targetClass' => TimezoneGroup::class, 'targetAttribute' => ['group_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'identifier' => 'Identifier',
            'name' => 'Name',
            'order' => 'Order',
            'region_id' => 'Region ID',
            'group_id' => 'Group ID',
        ];
    }

    /**
     * @return ActiveQuery<Country>
     */
    public function getCountries(): ActiveQuery
    {
        return $this->hasMany(Country::class, ['id' => 'country_id'])->viaTable('timezone_country', ['timezone_id' => 'id']);
    }

    /**
     * @return ActiveQuery<TimezoneGroup>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(TimezoneGroup::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<Region>
     */
    public function getRegion(): ActiveQuery
    {
        return $this->hasOne(Region::class, ['id' => 'region_id']);
    }

    /**
     * @return ActiveQuery<TimezoneCountry>
     */
    public function getTimezoneCountries(): ActiveQuery
    {
        return $this->hasMany(TimezoneCountry::class, ['timezone_id' => 'id']);
    }
}
