<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Throwable;
use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

use function array_filter;
use function escapeshellarg;
use function fclose;
use function fwrite;
use function implode;
use function is_array;
use function mb_convert_encoding;
use function proc_close;
use function proc_open;
use function sprintf;
use function stream_get_contents;
use function trim;
use function vsprintf;

final class UserAgentHelper
{
    public static function summary(
        ?string $userAgent,
        ?string $defaultValue = null,
        ?string $language = null,
    ): ?string {
        if (!$bowser = static::bowser($userAgent)) {
            return $defaultValue;
        }

        $result = array_filter([
            static::browserSummary($bowser),
            static::osSummary($bowser),
            static::platformSummary($bowser, $language),
        ]);

        return $result ? implode(' / ', $result) : $defaultValue;
    }

    /**
     * @return array<mixed>|null
     */
    public static function bowser(?string $userAgent): ?array
    {
        if ($userAgent === null) {
            return null;
        }

        $userAgent = trim((string)mb_convert_encoding((string)$userAgent, 'ASCII', 'ASCII'));
        if ($userAgent === '') {
            return null;
        }

        $cmdline = vsprintf('/usr/bin/env %s %s 2>/dev/null', [
            escapeshellarg('node'),
            escapeshellarg(Yii::getAlias('@app/bin/bowser')),
        ]);
        $descSpec = [
            ['pipe', 'r'],
            ['pipe', 'w'],
        ];
        $pipes = null;
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- proc_open() warns when it cannot start the process; the result tells it
        $handle = @proc_open($cmdline, $descSpec, $pipes);
        if (!$handle) {
            return null;
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a process that ends early breaks the pipe; its status tells it
        @fwrite($pipes[0], $userAgent);
        fclose($pipes[0]);

        $json = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($handle);
        if ($status != 0) {
            return null;
        }

        try {
            $data = Json::decode($json);
            return is_array($data) ? $data : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * @param array<mixed> $data
     */
    protected static function platformSummary(array $data, ?string $language): ?string
    {
        switch (ArrayHelper::getValue($data, 'platform.type')) {
            case 'desktop':
                $type = Yii::t('app-device', 'PC', [], $language);
                break;

            case 'mobile':
                $type = Yii::t('app-device', 'Mobile', [], $language);
                break;

            case 'tablet':
                $type = Yii::t('app-device', 'Tablet', [], $language);
                break;

            case 'tv':
                $type = Yii::t('app-device', 'TV', [], $language);
                break;

            default:
                return null;
        }

        $name = TypeHelper::stringOrNull(ArrayHelper::getValue($data, 'platform.model'));
        return $name
            ? sprintf('%s (%s)', $name, $type)
            : $type;
    }

    /**
     * @param array<mixed> $data
     */
    protected static function osSummary(array $data): ?string
    {
        $name = TypeHelper::stringOrNull(ArrayHelper::getValue($data, 'os.name'));
        if (!$name) {
            return null;
        }

        $version = TypeHelper::stringOrNull(
            ArrayHelper::getValue(
                $data,
                'os.versionName',
                ArrayHelper::getValue($data, 'os.version'),
            ),
        );
        return $version
            ? ($name . ' ' . $version)
            : $name;
    }

    /**
     * @param array<mixed> $data
     */
    protected static function browserSummary(array $data): ?string
    {
        return TypeHelper::stringOrNull(ArrayHelper::getValue($data, 'browser.name'));
    }
}
