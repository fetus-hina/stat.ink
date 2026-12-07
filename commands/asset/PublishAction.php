<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\asset;

use Uri\WhatWg\Url as WhatWgUrl;
use app\components\helpers\TypeHelper;
use yii\base\Action;
use yii\helpers\Url;

use function escapeshellarg;
use function fwrite;
use function implode;
use function passthru;
use function sprintf;

use const STDERR;

final class PublishAction extends Action
{
    public function run(): int
    {
        $url = Url::to(['site/asset-publish'], true);
        [$host, $port] = $this->getHostAndPortFromURL($url);
        if (TypeHelper::isBlank($host) || ($port ?? 0) === 0) {
            fwrite(STDERR, "Unable to detect host name/port\n");
            return 1;
        }

        $cmdline = implode(' ', [
            'curl',
            '-fsSL',
            '--insecure',
            '--resolve',
            escapeshellarg(sprintf('%s:%d:127.0.0.1', $host, $port)),
            escapeshellarg($url),
        ]);
        echo '$ ' . $cmdline . "\n";

        passthru($cmdline, $status);
        return $status;
    }

    /**
     * @return array{string|null, int|null}
     */
    private function getHostAndPortFromURL(string $url): array
    {
        $parsedUrl = WhatWgUrl::parse($url);
        if (
            $parsedUrl !== null &&
            ($parsedUrl->getScheme() === 'http' || $parsedUrl->getScheme() === 'https')
        ) {
            return [
                $parsedUrl->getAsciiHost(),
                $parsedUrl->getPort() ?? ($parsedUrl->getScheme() === 'http' ? 80 : 443),
            ];
        }
        return [null, null];
    }
}
