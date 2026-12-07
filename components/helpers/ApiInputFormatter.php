<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use yii\base\Component;
use yii\db\BaseActiveRecord;

use function filter_var;
use function preg_match;
use function str_starts_with;
use function substr;
use function trim;

use const FILTER_VALIDATE_INT;

final class ApiInputFormatter extends Component
{
    public function asString(mixed $value): ?string
    {
        $value = trim(TypeHelper::stringOrNull($value) ?? '');
        if ($value === '') {
            return null;
        }

        return $value;
    }

    public function asInteger(mixed $value): ?int
    {
        $value = $this->asString($value);
        if ($value === null) {
            return null;
        }

        $value = filter_var($value, FILTER_VALIDATE_INT);
        return $value === false ? null : $value;
    }

    public function asKeyId(
        mixed $value,
        string $class,
        string $keyColumn = 'key',
        ?string $splatnetIdColumn = null,
    ): ?int {
        $value = $this->asString($value);
        if ($value === null) {
            return null;
        }

        if ($splatnetIdColumn !== null && str_starts_with($value, '#') && preg_match('/^#\d+$/', $value) === 1) {
            $model = $class::findOne([$splatnetIdColumn => substr($value, 1)]);
        } else {
            $model = $class::findOne([$keyColumn => $value]);
        }
        return $model instanceof BaseActiveRecord ? TypeHelper::intOrNull($model->getAttribute('id')) : null;
    }
}
