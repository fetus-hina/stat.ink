<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v2\battle;

use app\actions\api\v2\PreflightTrait;
use yii\base\Action;
use yii\web\Response;

final class OptionsAction extends Action
{
    use PreflightTrait;

    public bool $isPostable = false;

    public function run(): Response
    {
        return $this->preflight($this->isPostable);
    }
}
