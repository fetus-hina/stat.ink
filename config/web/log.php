<?php

/**
 * @copyright Copyright (C) 2018-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\enums\HttpStatus;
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
                    static fn (HttpStatus $status): string => sprintf('%s:%03d', HttpException::class, $status->value),
                    [
                        HttpStatus::BadRequest,
                        HttpStatus::Unauthorized,
                        HttpStatus::Forbidden,
                        HttpStatus::NotFound,
                        HttpStatus::MethodNotAllowed,
                        HttpStatus::Gone,
                        HttpStatus::UriTooLong,
                    ],
                ),
                [
                ],
            ),
        ],
    ],
];
