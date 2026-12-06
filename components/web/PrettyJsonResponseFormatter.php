<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use Override;
use yii\helpers\Json;
use yii\web\JsonResponseFormatter;

use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

final class PrettyJsonResponseFormatter extends JsonResponseFormatter
{
    /**
     * @inheritdoc
     */
    #[Override]
    protected function formatJson($response): void
    {
        $response->getHeaders()
            ->set('Content-Type', 'application/json; charset=UTF-8')
            ->set('Access-Control-Allow-Origin', '*');
        if ($response->data !== null) {
            $response->content = Json::encode(
                $response->data,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            );
        }
    }
}
