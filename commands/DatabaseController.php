<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Override;
use app\commands\database\VacuumAction;
use yii\console\Controller;

final class DatabaseController extends Controller
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function actions(): array
    {
        return [
            'vacuum' => VacuumAction::class,
        ];
    }
}
