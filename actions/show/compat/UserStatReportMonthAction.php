<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\compat;

use yii\base\Action;
use yii\web\Response;

final class UserStatReportMonthAction extends Action
{
    use RedirectTrait;

    public function run(string $screen_name, int $year, int $month): Response
    {
        return $this->redirect([
            '/show/user-stat-report',
            'screen_name' => $screen_name,
            'year' => $year,
            'month' => $month,
        ]);
    }
}
