<?php

/**
 * @copyright Copyright (C) 2017-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\show\compat;

use yii\base\Action;
use yii\web\Response;

final class EditBattleAction extends Action
{
    use RedirectTrait;

    public function run(string $screen_name, string $battle): Response
    {
        return $this->redirect(['/show/edit-battle', 'screen_name' => $screen_name, 'battle' => $battle]);
    }
}
