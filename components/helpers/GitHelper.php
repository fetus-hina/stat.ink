<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use DateTimeImmutable;
use RuntimeException;
use Yii;
use yii\i18n\Formatter;

use function escapeshellarg;
use function explode;
use function min;
use function str_starts_with;
use function substr;
use function time;
use function vsprintf;

final class GitHelper
{
    public static function getCopyrightYear(string $path): string
    {
        $earliestCommit = self::getEarliestCommitTimestamp($path);

        $f = Yii::createObject([
            'class' => Formatter::class,
            'timeZone' => 'Asia/Tokyo',
        ]);

        $startYear = $f->asDate($earliestCommit, 'yyyy');
        $currentYear = $f->asDate(new DateTimeImmutable(), 'yyyy');

        return $startYear === $currentYear
            ? $startYear
            : vsprintf('%s-%s', [$startYear, $currentYear]);
    }

    public static function getEarliestCommitTimestamp(string $path): DateTimeImmutable
    {
        $cmdline = vsprintf('/usr/bin/env git log --follow --name-status --pretty=%s -- %s', [
            escapeshellarg('@%at %ct'),
            escapeshellarg($path),
        ]);
        $result = ShellCommand::run($cmdline);
        if (!$result->isSuccessful()) {
            throw new RuntimeException('Could not get commits');
        }

        return new DateTimeImmutable('@' . (self::parseEarliestTimestamp($result->lines) ?? time()));
    }

    /**
     * Returns the earliest author or commit time in the output of `git log --follow --name-status`
     *
     * The history goes back through the renames of the file, but stops at the commit that made the file from a copy
     * of another file: git follows the copies too, whose older history is not of this file.
     *
     * @param list<string> $lines The lines of the log, each commit as "@<author time> <commit time>" and its status
     */
    public static function parseEarliestTimestamp(array $lines): ?int
    {
        $earliest = null;
        foreach ($lines as $line) {
            if (str_starts_with($line, '@')) {
                foreach (explode(' ', substr($line, 1)) as $time) {
                    $earliest = min($earliest ?? (int)$time, (int)$time);
                }
            } elseif (str_starts_with($line, 'C')) {
                break;
            }
        }

        return $earliest;
    }
}
