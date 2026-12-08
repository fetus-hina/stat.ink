<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\db;

use Codeception\Test\Unit;
use LogicException;
use app\components\db\Connection;

final class ConnectionTest extends Unit
{
    public function testRollBackByValues(): void
    {
        $this->assertTrue(Connection::isRollBackResult(false, [false, null]));
        $this->assertTrue(Connection::isRollBackResult(null, [false, null]));
        $this->assertFalse(Connection::isRollBackResult(true, [false, null]));

        // Compared strictly
        $this->assertFalse(Connection::isRollBackResult(0, [false, null]));
    }

    public function testRollBackByValuesThatLookCallable(): void
    {
        // A list of values is never called, even when it looks like [class, method]
        $values = [self::class, 'helperThatMustNotBeCalled'];
        $this->assertFalse(Connection::isRollBackResult(true, $values));
        $this->assertTrue(Connection::isRollBackResult(self::class, $values));
    }

    public function testRollBackByClosure(): void
    {
        $this->assertTrue(Connection::isRollBackResult(0, static fn (int $result): bool => $result === 0));
        $this->assertFalse(Connection::isRollBackResult(1, static fn (int $result): bool => $result === 0));
    }

    public static function helperThatMustNotBeCalled(): bool
    {
        throw new LogicException('The list of values was called');
    }
}
