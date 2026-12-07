<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use NoDiscard;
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
     * A command that cannot run, because exec() cannot fork or the working directory cannot be entered,
     * gives ShellCommandResult::STATUS_NOT_RUN instead of a warning.
     *
     * @param string $cmdline The command line, with its arguments escaped
     * @param string $workingDirectory The working directory, or its alias; the application directory by default
     */
    #[NoDiscard('the result is the only report of a failed command')]
    public static function run(string $cmdline, string $workingDirectory = '@app'): ShellCommandResult
    {
        $directory = TypeHelper::string(Yii::getAlias($workingDirectory));

        // The current directory may be gone already; then there is nothing to go back to
        $cwd = getcwd();

        // phpcs:ignore Generic.PHP.NoSilencedErrors -- a directory that cannot be entered warns; the result tells it
        if (!@chdir($directory)) {
            return self::notRun();
        }

        try {
            return self::exec($cmdline);
        } finally {
            if ($cwd !== false) {
                // phpcs:ignore Generic.PHP.NoSilencedErrors -- the previous directory may be gone; nothing can be done
                @chdir($cwd);
            }
        }
    }

    private static function exec(string $cmdline): ShellCommandResult
    {
        $lines = [];
        $status = ShellCommandResult::STATUS_NOT_RUN;
        // phpcs:ignore Generic.PHP.NoSilencedErrors -- exec() warns when it cannot fork; the result tells it
        if (@exec($cmdline, $lines, $status) === false) {
            return self::notRun();
        }

        return new ShellCommandResult($status, $lines);
    }

    private static function notRun(): ShellCommandResult
    {
        return new ShellCommandResult(ShellCommandResult::STATUS_NOT_RUN, []);
    }
}
