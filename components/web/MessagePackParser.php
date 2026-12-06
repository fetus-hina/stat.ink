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
use function msgpack_unpack;

final class MessagePackParser implements RequestParserInterface
{
    public bool $throwException = true;

    /**
     * @return mixed the unpacked body, which is a scalar if the body packs a scalar
     */
    #[Override]
    public function parse($rawBody, $contentType): mixed
    {
        if (!extension_loaded('msgpack')) {
            throw new BadRequestHttpException('Msgpack is not supported in this app server');
        }

        ini_set('msgpack.php_only', '0');

        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a broken body warns; the result tells it
        $unpacked = @msgpack_unpack($rawBody);
        if ($unpacked === null && $rawBody !== chr(0xc0)) {
            throw new BadRequestHttpException('Invalid MsgPack data in request body');
        }

        return $unpacked;
    }
}
