<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\commands;

use Override;
use app\commands\license\LicenseCheckTrait;
use app\commands\license\LicenseExtractTrait;
use yii\console\Controller;

final class LicenseController extends Controller
{
    use LicenseCheckTrait;
    use LicenseExtractTrait;

    #[Override]
    public $defaultAction = 'check';
}
