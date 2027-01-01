<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\compat;

use Yii;
use yii\base\Action;
use yii\web\Response;

final class UserStatByAction extends Action
{
    use RedirectTrait;

    public function run(string $screen_name, string $by): Response
    {
        $params = ["/show/user-stat-{$by}"] + Yii::$app->request->getQueryParams();
        unset($params['by']);
        return $this->redirect($params);
    }
}
