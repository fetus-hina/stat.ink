<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use yii\console\ExitCode;

use function array_last;

/**
 * The result of ShellCommand::run()
 */
final readonly class ShellCommandResult
{
    /**
     * The status of a command that could not run
     */
    public const int STATUS_NOT_RUN = -1;

    /**
     * @param int $status The exit status; STATUS_NOT_RUN when the command could not run
     * @param list<string> $lines The output lines, without their trailing whitespace
     */
    public function __construct(
        public int $status,
        public array $lines,
    ) {
    }

    public function isSuccessful(): bool
    {
        return $this->status === ExitCode::OK;
    }

    /**
     * Returns the last output line, as exec() returns it, or null without output
     */
    public function getLastLine(): ?string
    {
        return array_last($this->lines);
    }
}
