<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\db;

use Codeception\Test\Unit;
use LogicException;
use RuntimeException;
use app\components\db\Connection;

use function array_map;
use function intval;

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

    public function testCommitAndRollBack(): void
    {
        $db = self::createDb();
        $level = self::level($db);

        $this->assertTrue($db->transactionEx(static fn (Connection $db): bool => self::insert($db, 1)));
        $this->assertFalse($db->transactionEx(static fn (Connection $db): bool => !self::insert($db, 2)));

        $this->assertSame([1], self::values($db));
        $this->assertSame($level, self::level($db));
    }

    public function testNestedTransactionRollsBackOnlyItsOwnLevel(): void
    {
        $db = self::createDb();
        $level = self::level($db);

        $db->transactionEx(static function (Connection $db): bool {
            self::insert($db, 1);
            $db->transactionEx(static fn (Connection $db): bool => !self::insert($db, 2));
            return true;
        });

        $this->assertSame([1], self::values($db));
        $this->assertSame($level, self::level($db));
    }

    public function testCallbackLeavingNestedTransactionOpen(): void
    {
        $db = self::createDb();
        $level = self::level($db);

        try {
            $db->transactionEx(static function (Connection $db): bool {
                self::insert($db, 1);
                $db->beginTransaction();
                self::insert($db, 2);
                return true;
            });
            $this->fail('No exception was thrown');
        } catch (LogicException) {
        }

        $this->assertSame([], self::values($db));
        $this->assertSame($level, self::level($db));
    }

    public function testCallbackThrowingWithNestedTransactionOpen(): void
    {
        $db = self::createDb();
        $level = self::level($db);

        try {
            $db->transactionEx(static function (Connection $db): never {
                self::insert($db, 1);
                $db->beginTransaction();
                self::insert($db, 2);
                throw new RuntimeException('failure in the callback');
            });
            $this->fail('No exception was thrown');
        } catch (RuntimeException $e) {
            $this->assertSame('failure in the callback', $e->getMessage());
        }

        $this->assertSame([], self::values($db));
        $this->assertSame($level, self::level($db));
    }

    public function testOuterTransactionSurvivesNestedCallbackLeavingTransactionOpen(): void
    {
        $db = self::createDb();
        $level = self::level($db);
        $outer = $db->beginTransaction();
        self::insert($db, 1);

        try {
            $db->transactionEx(static function (Connection $db): bool {
                self::insert($db, 2);
                $db->beginTransaction();
                return true;
            });
            $this->fail('No exception was thrown');
        } catch (LogicException) {
        }

        $this->assertSame($level + 1, self::level($db));
        $outer->commit();
        $this->assertSame([1], self::values($db));
    }

    private static function createDb(): Connection
    {
        $db = new Connection(['dsn' => 'sqlite::memory:']);
        $db->createCommand('CREATE TABLE t (v INTEGER NOT NULL)')->execute();
        return $db;
    }

    /**
     * The nesting level of the connection
     *
     * The Yii2 module of Codeception may have begun a transaction on the connection already.
     */
    private static function level(Connection $db): int
    {
        return $db->getTransaction()?->level ?? 0;
    }

    private static function insert(Connection $db, int $value): bool
    {
        $db->createCommand()->insert('t', ['v' => $value])->execute();
        return true;
    }

    /**
     * @return int[]
     */
    private static function values(Connection $db): array
    {
        return array_map(
            intval(...),
            $db->createCommand('SELECT v FROM t ORDER BY v')->queryColumn(),
        );
    }

    public static function helperThatMustNotBeCalled(): bool
    {
        throw new LogicException('The list of values was called');
    }
}
