<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use RuntimeException;
use Yii;

use function chdir;
use function exec;
use function getcwd;

/**
 * Runs a command line with exec()
 */
final class ShellCommand
{
    /**
     * Runs a command line in the working directory and returns its exit status and output
     *
     * A command that cannot run (exec() cannot fork) gives the status -1 instead of a warning.
     *
     * @param string $cmdline The command line, with its arguments escaped
     * @param string $workingDirectory The working directory, or its alias; the application directory by default
     * @throws RuntimeException if the working directory cannot be entered
     */
    public static function run(string $cmdline, string $workingDirectory = '@app'): ShellCommandResult
    {
        $directory = TypeHelper::string(Yii::getAlias($workingDirectory));
        $cwd = getcwd();
        if ($cwd === false) {
            throw new RuntimeException('Could not get the current working directory');
        }

        // phpcs:ignore Generic.PHP.NoSilencedErrors -- the result tells the failure, which throws instead of warning
        if (!@chdir($directory)) {
            throw new RuntimeException("Could not enter the working directory {$directory}");
        }

        try {
            return self::exec($cmdline);
        } finally {
            // phpcs:ignore Generic.PHP.NoSilencedErrors -- the previous directory may be gone; nothing can be done then
            @chdir($cwd);
        }
    }

    private static function exec(string $cmdline): ShellCommandResult
    {
        $lines = [];
        $status = -1;
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- exec() warns when it cannot fork; the status -1 tells it
        if (@exec($cmdline, $lines, $status) === false) {
            return new ShellCommandResult(-1, []);
        }

        return new ShellCommandResult($status, $lines);
    }
}
