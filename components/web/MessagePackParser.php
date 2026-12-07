<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use Override;
use yii\web\BadRequestHttpException;
use yii\web\RequestParserInterface;

use function chr;
use function extension_loaded;
use function ini_set;
use function is_array;
use function is_object;
use function msgpack_unpack;

final class MessagePackParser implements RequestParserInterface
{
    public bool $throwException = true;

    /**
     * @return array<mixed>|object the unpacked body, or an empty array for nil and false, as JsonParser
     *     gives for null
     */
    #[Override]
    public function parse($rawBody, $contentType): array|object
    {
        if (!extension_loaded('msgpack')) {
            throw new BadRequestHttpException('Msgpack is not supported in this app server');
        }

        ini_set('msgpack.php_only', '0');

        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a broken body warns; the result tells it
        $unpacked = @msgpack_unpack($rawBody);
        // msgpack_unpack() gives false for a broken body, and null for some; tell them from nil and false
        if (
            ($unpacked === null && $rawBody !== chr(0xc0)) ||
            ($unpacked === false && $rawBody !== chr(0xc2))
        ) {
            throw new BadRequestHttpException('Invalid MsgPack data in request body');
        }

        if ($unpacked === null || $unpacked === false) {
            return [];
        }

        // msgpack_unpack() reads the first value only, so a body of another format (JSON, for example)
        // may give a scalar
        if (!is_array($unpacked) && !is_object($unpacked)) {
            throw new BadRequestHttpException('The MsgPack data in request body is not a map');
        }

        return $unpacked;
    }
}
