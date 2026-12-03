<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

namespace app\components\web;

use Override;
use app\components\helpers\TypeHelper;
use yii\web\BadRequestHttpException;
use yii\web\Request as Base;
use yii\web\UnsupportedMediaTypeHttpException;

use function gzdecode;
use function is_object;
use function is_string;
use function stripos;
use function strtoupper;

class Request extends Base
{
    #[Override]
    public function getMethod()
    {
        $method = TypeHelper::stringOrNull($_SERVER['REQUEST_METHOD'] ?? null) ?: '?';
        if (strtoupper($method) === 'POST') {
            $type = $this->headers->get('Content-Type', '');
            if (
                stripos($type ?? '', 'application/json') !== false ||
                    stripos($type ?? '', 'application/x-msgpack') !== false
            ) {
                $params = $this->getBodyParams();
                $override = is_object($params)
                    ? ($params->{$this->methodParam} ?? null)
                    : ($params[$this->methodParam] ?? null);
                // An override other than a string (an array of JSON, for example) is ignored
                if (is_string($override)) {
                    return strtoupper($override);
                }
            }
        }
        return parent::getMethod();
    }

    public function getRawBody()
    {
        $rawBody = parent::getRawBody();
        $contentEncoding = $this->headers->get('Content-Encoding', 'identity');
        switch ($contentEncoding) {
            case 'gzip':
                $rawBody = @gzdecode($rawBody);
                if ($rawBody !== false) {
                    return $rawBody;
                }
                throw new BadRequestHttpException('Request body(gziped) is broken.');

            case 'identity':
                return $rawBody;

            default:
                throw new UnsupportedMediaTypeHttpException('Unsupported Content-Encoding: ' . $contentEncoding);
        }
    }
}
