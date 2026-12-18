<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\models\UserStat2;

final class UserStat2LockTest extends Unit
{
    public function testTheLockNameIsThatOfTheModel(): void
    {
        // The name that getLock() took when it was a method of the model. A process that runs the code of another
        // version must take the same lock
        $this->assertSame(
            'method=app%5Cmodels%5CUserStat2%3A%3AgetLock&id=42',
            UserStat2::getLockName(42),
        );
    }

    public function testTheLockNameIsPerUser(): void
    {
        $this->assertNotSame(UserStat2::getLockName(1), UserStat2::getLockName(2));
    }
}
