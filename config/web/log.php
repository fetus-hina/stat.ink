<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\log\FileTarget;
use yii\web\HttpException;

return [
    'traceLevel' => defined('YII_DEBUG') && YII_DEBUG ? 3 : 0,
    'targets' => [
        [
            'class' => FileTarget::class,
            'levels' => ['error', 'warning'],
            'maskVars' => [
                '_COOKIE.*',
                '_POST.*',
                '_SERVER.HTTP_AUTHORIZATION',
                '_SERVER.HTTP_COOKIE',
                '_SERVER.PHP_AUTH_PW',
                '_SERVER.PHP_AUTH_USER',
                '_SESSION.*',
            ],
            'except' => array_merge(
                array_map(
                    static fn (int $httpStatus): string => sprintf('%s:%03d', HttpException::class, $httpStatus),
                    [400, 401, 403, 404, 405, 410, 414],
                ),
                [
                ],
            ),
        ],
    ],
];
