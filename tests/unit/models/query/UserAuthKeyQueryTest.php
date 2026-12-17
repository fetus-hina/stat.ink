<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models\query;

use Codeception\Test\Unit;
use app\components\helpers\db\Now;
use app\models\UserAuthKey;
use app\models\query\UserAuthKeyQuery;

final class UserAuthKeyQueryTest extends Unit
{
    public function testFindReturnsTheQueryWithoutConditions(): void
    {
        $query = UserAuthKey::find();

        $this->assertInstanceOf(UserAuthKeyQuery::class, $query);
        $this->assertNull($query->where);
    }

    public function testValidExcludesTheExpiredKeys(): void
    {
        $where = UserAuthKey::find()->valid()->where;

        $this->assertIsArray($where);
        $this->assertSame(['>=', '{{user_auth_key}}.[[expires_at]]'], [$where[0], $where[1]]);
        $this->assertInstanceOf(Now::class, $where[2]);
    }
}
