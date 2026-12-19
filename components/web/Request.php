<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use Override;
use app\components\helpers\TypeHelper;
use yii\base\Exception as YiiException;
use yii\web\BadRequestHttpException;
use yii\web\HttpException;
use yii\web\Request as Base;
use yii\web\UnsupportedMediaTypeHttpException;

use function explode;
use function get_object_vars;
use function gzdecode;
use function in_array;
use function is_array;
use function is_object;
use function is_string;
use function strtoupper;

final class Request extends Base
{
    #[Override]
    public function getMethod(): string
    {
        // The request component reads the server variables itself, as the parent does
        $method = TypeHelper::nonEmptyStringOrNull(TypeHelper::stringOrNull($_SERVER['REQUEST_METHOD'] ?? null)) ?? '?';
        if (strtoupper($method) === 'POST') {
            // The media type as getBodyParams() looks up the parser with it. Reading the body without
            // the parser would call this method again from getBodyParams() without end.
            $contentType = explode(';', $this->getContentType(), 2)[0];
            if (
                in_array($contentType, ['application/json', 'application/msgpack', 'application/x-msgpack'], true) &&
                isset($this->parsers[$contentType])
            ) {
                try {
                    $params = $this->getBodyParams();
                } catch (YiiException $e) {
                    // A broken body is reported where the action reads it. Throwing it here fails the
                    // error page too, which also asks for the method. (The parsers throw HttpException,
                    // which getBodyParams() does not declare.)
                    if (!$e instanceof HttpException) {
                        throw $e;
                    }

                    return parent::getMethod();
                }

                $override = match (true) {
                    is_object($params) => get_object_vars($params)[$this->methodParam] ?? null,
                    is_array($params) => $params[$this->methodParam] ?? null,
                    default => null,
                };
                // An override other than a string (an array of JSON, for example) is ignored, and so is
                // one to a read method as the parent does for the _method of a form, which would skip
                // the CSRF validation
                if (is_string($override)) {
                    $override = strtoupper($override);
                    if (!in_array($override, ['GET', 'HEAD', 'OPTIONS'], true)) {
                        return $override;
                    }
                }
            }
        }
        return parent::getMethod();
    }

    #[Override]
    public function getRawBody(): string
    {
        $rawBody = parent::getRawBody();
        $contentEncoding = $this->headers->get('Content-Encoding', 'identity');
        switch ($contentEncoding) {
            case 'gzip':
                // phpcs:ignore Generic.PHP.NoSilencedErrors -- a broken gzip body warns; the result tells it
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

    /**
     * The params of the body as an array, for Model::load()
     *
     * A parser may give an object, which is taken as no params, as the callers did before.
     *
     * @return array<mixed>
     */
    public function getBodyParamsAsArray(): array
    {
        $params = $this->getBodyParams();
        return is_array($params) ? $params : [];
    }
}
