<?php

/**
 * @copyright Copyright (C) 2021-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands\asset;

use ParagonIE\ConstantTime\Base32;
use Random\Engine\Secure;
use Random\Randomizer;
use Yii;
use app\components\helpers\ShellCommand;
use app\components\helpers\TypeHelper;
use yii\base\Action;
use yii\console\ExitCode;

use function bin2hex;
use function escapeshellarg;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function fprintf;
use function hex2bin;
use function implode;
use function is_readable;
use function preg_match;
use function sprintf;
use function trim;

use const STDERR;

final class UpRevisionAction extends Action
{
    /**
     * Update revision number of assets
     *
     * You should be update the number on deploy action.
     * The number will be used in public asset path.
     */
    public function run(): int
    {
        $path = (string)Yii::getAlias('@app/config/asset-revision.php');
        $revision = $this->getRevision();

        $php = [];
        $php[] = '<?php';
        $php[] = '';
        $php[] = 'declare(strict_types=1);';
        $php[] = '';
        $php[] = '// This config file is updated by `yii asset/up-revision`.';
        $php[] = '// DO NOT EDIT';
        $php[] = '';
        $php[] = sprintf("return '%s';", $revision);

        file_put_contents($path, implode("\n", $php) . "\n");
        fprintf(STDERR, "Asset revision is updated to %s.\n", $revision);

        return ExitCode::OK;
    }

    private function getRevision(): string
    {
        return YII_ENV_DEV
            ? $this->generateRandomRevision()
            : (
                $this->getRevisionByDeployerFile()
                    ?? $this->getRevisionByGit()
                    ?? $this->generateRandomRevision()
            );
    }

    private function getRevisionByDeployerFile(): ?string
    {
        $path = (string)Yii::getAlias('@app/REVISION');
        if (file_exists($path) && is_readable($path)) {
            $revision = trim((string)file_get_contents($path));
            if (preg_match('/^[0-9a-f]{40,}$/i', $revision) === 1) {
                return $this->makeGitShortRevision($revision);
            }
        }

        return null;
    }

    private function getRevisionByGit(): ?string
    {
        $cmdline = implode(' ', [
            '/usr/bin/env',
            escapeshellarg('git'),
            escapeshellarg('rev-parse'),
            escapeshellarg('HEAD'),
            '2>/dev/null',
        ]);
        $result = ShellCommand::run($cmdline);
        $line = $result->getLastLine();
        if ($result->isSuccessful() && $line !== null) {
            $revision = trim($line);
            if (preg_match('/^[0-9a-f]{40,}$/i', $revision) === 1) {
                return $this->makeGitShortRevision($revision);
            }
        }

        return null;
    }

    private function generateRandomRevision(): string
    {
        $randomizer = new Randomizer(new Secure());
        return $this->makeGitShortRevision(bin2hex($randomizer->getBytes(20)));
    }

    private function makeGitShortRevision(string $revision): string
    {
        return $revision
            |> hex2bin(...)
            |> TypeHelper::string(...)
            |> Base32::encodeUnpadded(...);
    }
}
