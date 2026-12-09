<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components;

use DateTimeImmutable;
use Throwable;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\ShellCommand;
use app\components\helpers\TypeHelper;

use function array_filter;
use function array_shift;
use function count;
use function escapeshellarg;
use function explode;
use function file_exists;
use function is_executable;
use function preg_match;
use function sprintf;
use function trim;
use function usort;
use function version_compare;

final class Version
{
    private static string|false|null $revision = null;
    private static string|false|null $shortRevision = null;
    private static DateTimeImmutable|false|null $lastCommited = null;

    public static function getVersion(): string
    {
        return Yii::$app->version;
    }

    public static function getRevision(): ?string
    {
        self::fetchRevision();
        return TypeHelper::nonEmptyStringOrNull(self::$revision);
    }

    public static function getShortRevision(): ?string
    {
        self::fetchRevision();
        return TypeHelper::nonEmptyStringOrNull(self::$shortRevision);
    }

    public static function getLastCommited(): ?DateTimeImmutable
    {
        self::fetchRevision();
        return self::$lastCommited === false ? null : self::$lastCommited;
    }

    public static function getFullHash(string $shortHash): ?string
    {
        $lines = self::doGit(sprintf('git rev-parse %s -q', escapeshellarg($shortHash)));
        return $lines !== false ? array_shift($lines) : null;
    }

    /**
     * @return string[]
     */
    public static function getVersionTags(?string $hash = null): array
    {
        $revision = $hash ?? static::getRevision();

        if (preg_match('/^[0-9a-f]+$/', $revision ?? '') !== 1) {
            return [];
        }

        if (($lines = self::doGit(sprintf('git tag --points-at %s', escapeshellarg($revision)))) === false) {
            return [];
        }

        $lines = array_filter($lines, static fn (string $line): bool => preg_match('/^v?\d+\.\d+\.\d+/', $line) === 1);

        usort($lines, static fn (string $a, string $b): int => version_compare($b, $a));

        return $lines;
    }

    private static function fetchRevision(): void
    {
        if (
            self::$revision !== null &&
                self::$shortRevision !== null &&
                self::$lastCommited !== null
        ) {
            return;
        }

        try {
            $revisions = self::parseRevisionLine(self::getGitLog('%H:%h:%cd'));
            $lastCommited = $revisions === null ? null : DateTimeHelper::fromTimestamp($revisions[2]);
        } catch (Throwable $e) {
            $revisions = null;
            $lastCommited = null;
        }

        if ($revisions === null || $lastCommited === null) {
            self::$revision = false;
            self::$shortRevision = false;
            self::$lastCommited = false;
            return;
        }

        self::$revision = $revisions[0];
        self::$shortRevision = $revisions[1];
        self::$lastCommited = $lastCommited;
    }

    /**
     * Reads a "hash:short hash:raw date" line of git log
     *
     * @return array{string, string, int}|null null when the line is not available or not in the format
     */
    public static function parseRevisionLine(string|false $line): ?array
    {
        if ($line === false || $line === '') {
            return null;
        }

        $revisions = explode(':', $line);
        if (count($revisions) !== 3 || preg_match('/\A(\d+)/', $revisions[2], $match) !== 1) {
            return null;
        }

        return [$revisions[0], $revisions[1], (int)$match[1]];
    }

    private static function getGitLog(string $format): string|false
    {
        $gitCommand = sprintf(
            'git log -n 1 --format=%s --date=raw',
            escapeshellarg($format),
        );
        $lines = self::doGit($gitCommand);
        if ($lines === false || $lines === []) {
            return false;
        }
        return trim(array_shift($lines));
    }

    /**
     * @return string[]|false
     */
    private static function doGit(string $gitCommand): array|false
    {
        // FIXME: scl git19 があればそれを、無ければpathの通ったgitを使うひどい場当たりhack
        if (
            file_exists('/usr/bin/scl') &&
                is_executable('/usr/bin/scl') &&
                file_exists('/opt/rh/git19/enable')
        ) {
            $cmdline = sprintf(
                '/usr/bin/scl enable git19 %s',
                escapeshellarg($gitCommand),
            );
        } else {
            $cmdline = sprintf(
                '/bin/bash -c %s',
                escapeshellarg($gitCommand),
            );
        }

        $result = ShellCommand::run($cmdline);
        return $result->isSuccessful() ? $result->lines : false;
    }
}
