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
use function min;
use function time;
use function trim;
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
        $cmdline = vsprintf('/usr/bin/env git log --pretty=%s -- %s', [
            escapeshellarg('%at%n%ct'),
            escapeshellarg($path),
        ]);
        $result = ShellCommand::run($cmdline);
        if (!$result->isSuccessful()) {
            throw new RuntimeException('Could not get commits');
        }

        $earliest = time();
        foreach ($result->lines as $line) {
            if (($line = trim($line)) === '') {
                continue;
            }
            $earliest = min($earliest, (int)$line);
        }
        return new DateTimeImmutable('@' . $earliest);
    }
}
