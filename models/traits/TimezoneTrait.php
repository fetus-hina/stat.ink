<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use DateTimeZone;
use Override;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\Country;
use app\models\Timezone;
use yii\db\ActiveQuery;

use const SORT_ASC;

/**
 * Implements what gii does not generate for Timezone
 *
 * @property-read Country[] $sortedCountries
 */
#[InjectTo([Timezone::class])]
trait TimezoneTrait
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
