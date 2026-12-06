<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\grid;

use Closure;
use MathPHP\Exception\BadDataException;
use MathPHP\Statistics\Correlation;
use TypeError;
use Yii;
use app\models\StatWeapon3Usage;
use app\models\StatWeapon3UsagePerVersion;
use app\models\StatWeapon3XUsage;
use app\models\StatWeapon3XUsagePerVersion;
use yii\base\Model;
use yii\grid\DataColumn;
use yii\grid\GridView;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

use function count;
use function filter_var;
use function is_float;

use const FILTER_VALIDATE_FLOAT;

/**
 * The filter cell of a weapon stats column that shows the correlation coefficient between the column and the win rate
 */
final class WinRateCorrelationFilter
{
    public const int MIN_BATTLES = 10;
    private const int MIN_MODELS = 5;

    /**
     * Returns the content of the filter cell for the GridView column
     *
     * @param Closure(StatWeapon3Usage|StatWeapon3UsagePerVersion|StatWeapon3XUsage|StatWeapon3XUsagePerVersion): (int|float|null)|string $getter
     * @return Closure(Model, DataColumn, GridView): string
     */
    public static function create(Closure|string $getter): Closure
    {
        return static function (Model $unused1, DataColumn $unused2, GridView $grid) use ($getter): string {
            $coefficient = self::coefficient($grid->dataProvider->getModels(), $getter);
            return $coefficient === null
                ? ''
                : Html::encode(Yii::$app->formatter->asDecimal($coefficient, 3));
        };
    }

    /**
     * Returns the sample correlation coefficient between the value and the win rate
     *
     * Only the models with 10 or more battles and a value count. Returns null if fewer than 5 models count,
     * or if the coefficient is undefined.
     *
     * @param array<mixed> $models
     * @param Closure(StatWeapon3Usage|StatWeapon3UsagePerVersion|StatWeapon3XUsage|StatWeapon3XUsagePerVersion): (int|float|null)|string $getter
     */
    public static function coefficient(array $models, Closure|string $getter): ?float
    {
        $winRates = [];
        $values = [];
        foreach ($models as $model) {
            if (
                !$model instanceof StatWeapon3Usage &&
                !$model instanceof StatWeapon3UsagePerVersion &&
                !$model instanceof StatWeapon3XUsage &&
                !$model instanceof StatWeapon3XUsagePerVersion
            ) {
                throw new TypeError('The model is not a weapon stats model');
            }

            if ($model->battles < self::MIN_BATTLES) {
                continue;
            }

            $value = filter_var(ArrayHelper::getValue($model, $getter), FILTER_VALIDATE_FLOAT);
            if (is_float($value)) {
                $winRates[] = $model->wins / $model->battles;
                $values[] = $value;
            }
        }

        if (count($winRates) < self::MIN_MODELS) {
            return null;
        }

        try {
            return Correlation::r($winRates, $values);
        } catch (BadDataException) {
            // One of the variables has no variance
            return null;
        }
    }
}
