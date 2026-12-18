<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\openapi;

use Yii;
use yii\base\Component;

final class DateTime extends Component
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'object',
            'description' => Yii::t('app-apidoc1', 'Date and time'),
            'properties' => [
                'time' => [
                    'type' => 'integer',
                    'format' => 'int64',
                    'description' => Yii::t('app-apidoc1', 'Date and time expressed in Unix Time'),
                ],
                'iso8601' => [
                    'type' => 'string',
                    'format' => 'date-time',
                    'description' => Yii::t(
                        'app-apidoc1',
                        'Date and time expressed in ISO-8601 format',
                    ),
                ],
            ],
        ];
    }

    /**
     * @return list<class-string>
     */
    public static function openApiDepends(): array
    {
        return [];
    }
}
