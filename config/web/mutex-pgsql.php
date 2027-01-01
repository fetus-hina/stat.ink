<?php

/**
 * @copyright Copyright (C) 2018-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\mutex\PgsqlMutex;

return [
    'class' => PgsqlMutex::class,
    'db' => 'db',
];
