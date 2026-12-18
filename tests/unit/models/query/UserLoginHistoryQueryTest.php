<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models\query;

use Codeception\Test\Unit;
use app\models\UserLoginHistory;
use app\models\query\UserLoginHistoryQuery;

use function array_keys;

final class UserLoginHistoryQueryTest extends Unit
{
    public function testFindSelectsTheColumnsOnly(): void
    {
        $query = UserLoginHistory::find();

        $this->assertInstanceOf(UserLoginHistoryQuery::class, $query);
        $this->assertNull($query->select);
    }

    public function testWithMaskedRemoteAddrSelectsTheMaskedAddress(): void
    {
        $query = UserLoginHistory::find()->withMaskedRemoteAddr();

        // Yii keys the columns given as strings by themselves
        $this->assertSame(
            ['{{user_login_history}}.*', 'remote_addr_masked'],
            array_keys((array)$query->select),
        );
        $this->assertStringContainsString(
            'set_masklen',
            $query->createCommand()->getRawSql(),
        );
    }
}
