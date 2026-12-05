<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\license;

use app\components\helpers\ShellCommand;

use function fwrite;
use function implode;

use const STDERR;

trait Helper
{
    protected function execCommand(string $cmdline): ?string
    {
        $result = ShellCommand::run($cmdline);
        if (!$result->isSuccessful()) {
            fwrite(STDERR, "Failed to execute $cmdline (status={$result->status})\n");
            return null;
        }
        return implode("\n", $result->lines);
    }
}
