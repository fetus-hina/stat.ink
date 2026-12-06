<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\openapi;

use Yii;
use yii\base\Component;

use function implode;

final class Uuid extends Component
{
    use Util;

    /**
     * @return array<string, mixed>
     */
    public static function openApiSchema(): array
    {
        return [
            'type' => 'string',
            'format' => 'uuid',
            'pattern' => implode('-', [
                '[0-9a-f]{8}',
                '[0-9a-f]{4}',
                '[0-9a-f]{4}',
                '[0-9a-f]{4}',
                '[0-9a-f]{12}',
            ]),
            'nullable' => false,
            'description' => implode("\n", [
                Yii::t('app-apidoc2', 'Unique ID (UUID)'),
                '',
                Yii::t(
                    'app-apidoc2',
                    'Refer to [RFC 4122](https://tools.ietf.org/html/rfc4122) for format details.',
                ),
            ]),
        ];
    }

    /**
     * @return list<class-string>
     */
    public static function openApiDepends(): array
    {
        return [];
    }

    /**
     * @param array<int|string, mixed> $options
     */
    public static function example(string $category, string $value, array $options = []): string
    {
        return '982902e7-fde3-439f-94ef-b4e8dd93af95';
    }
}
