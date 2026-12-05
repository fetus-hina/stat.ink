<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Override;
use app\commands\bugfix\Btl2SplatnetJsonAction;
use app\commands\bugfix\EqualsInFilenameAction;
use app\commands\bugfix\S3sKillAssistAction;
use yii\console\Controller;

final class BugFixController extends Controller
{
    public bool $dryRun = false;

    #[Override]
    public function actions(): array
    {
        return [
            'btl2splatnet-json' => Btl2SplatnetJsonAction::class,
            'equals-in-filename' => EqualsInFilenameAction::class,
            's3s-kill-assist' => S3sKillAssistAction::class,
        ];
    }

    #[Override]
    public function options($actionID): array
    {
        $options = parent::options($actionID);
        if ($actionID === 'equals-in-filename') {
            $options[] = 'dryRun';
        }
        return $options;
    }
}
