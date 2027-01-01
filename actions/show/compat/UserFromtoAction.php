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

final class UserFromtoAction extends Action
{
    use RedirectTrait;

    public function run(string $screen_name, string $id_from, string $id_to): Response
    {
        return $this->redirect(['/show/user'] + Yii::$app->request->getQueryParams());
    }
}
