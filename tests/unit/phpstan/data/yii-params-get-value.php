<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\YiiParamsGetValue;

use Yii;
use yii\helpers\ArrayHelper;

use function PHPStan\Testing\assertType;

/**
 * @param array{a: int} $shape
 */
function run(array $shape): void
{
    // The params depend on the config files of the environment, some of which are not in the repository
    assertType('mixed', ArrayHelper::getValue(Yii::$app->params, 'discordInviteCode'));
    assertType('mixed', ArrayHelper::getValue(Yii::$app->params, 'cloudflareTurnstile.siteKey'));
    assertType('mixed', ArrayHelper::getValue(Yii::$app->params, ['cloudflareTurnstile', 'siteKey'], ''));

    // Other values are inferred by mspirkov/yii2-phpstan
    assertType('int', ArrayHelper::getValue($shape, 'a'));
}
