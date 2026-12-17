<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeZone;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use const SORT_ASC;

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
 * @property Region $region
 * @property TimezoneGroup $group
 * @property TimezoneCountry[] $timezoneCountries
 * @property Country[] $countries
 * @property-read Country[] $sortedCountries
 */
final class Timezone extends ActiveRecord
{
    /**
     * The time zone of a registered identifier, or the application's time zone
     */
    public static function findDateTimeZone(mixed $identifier): DateTimeZone
    {
        $identifier = TypeHelper::stringOrNull($identifier);
        $model = !TypeHelper::isBlank($identifier)
            ? self::findOne(['identifier' => $identifier])
            : null;

        return new DateTimeZone($model->identifier ?? Yii::$app->timeZone);
    }

    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()->orderBy([
            '{{timezone}}.[[order]]' => SORT_ASC,
        ]);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'timezone';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['identifier', 'name', 'region_id'], 'required'],
            [['order', 'region_id', 'group_id'], 'default', 'value' => null],
            [['order', 'region_id', 'group_id'], 'integer'],
            [['identifier', 'name'], 'string', 'max' => 32],
            [['identifier'], 'unique'],
            [['name'], 'unique'],
            [['order'], 'unique'],
            [['region_id'], 'exist', 'skipOnError' => true,
                'targetClass' => Region::class,
                'targetAttribute' => ['region_id' => 'id'],
            ],
            [['group_id'], 'exist', 'skipOnError' => true,
                'targetClass' => TimezoneGroup::class,
                'targetAttribute' => ['group_id' => 'id'],
            ],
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
            'identifier' => 'Identifier',
            'name' => 'Name',
            'order' => 'Order',
            'region_id' => 'Region ID',
            'group_id' => 'Group ID',
        ];
    }

    /**
     * @return ActiveQuery<Region>
     */
    public function getRegion(): ActiveQuery
    {
        return $this->hasOne(Region::class, ['id' => 'region_id']);
    }

    /**
     * @return ActiveQuery<TimezoneGroup>
     */
    public function getGroup(): ActiveQuery
    {
        return $this->hasOne(TimezoneGroup::class, ['id' => 'group_id']);
    }

    /**
     * @return ActiveQuery<TimezoneCountry>
     */
    public function getTimezoneCountries(): ActiveQuery
    {
        return $this->hasMany(TimezoneCountry::class, ['timezone_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Country>
     */
    public function getCountries(): ActiveQuery
    {
        return $this->hasMany(Country::class, ['id' => 'country_id'])->viaTable('timezone_country', ['timezone_id' => 'id']);
    }

    /**
     * The countries in the order of their keys
     *
     * @return ActiveQuery<Country>
     */
    public function getSortedCountries(): ActiveQuery
    {
        return $this->getCountries()
            ->orderBy([
                '{{country}}.[[key]]' => SORT_ASC,
            ]);
    }
}
