<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use LogicException;
use Override;
use RuntimeException;
use Throwable;
use app\components\db\Connection;
use app\components\helpers\db\TransactionFailure;
use yii\db\Connection as BaseConnection;
use yii\db\Transaction;

final class TransactionFailureTest extends Unit
{
    public function testRollsBackTheTransaction(): void
    {
        $db = self::createDb();
        $level = self::level($db);
        $db->beginTransaction();
        $db->createCommand()->insert('t', ['v' => 1])->execute();

        $this->assertFalse(TransactionFailure::rollBack($db, 'Could not save', __METHOD__));
        $this->assertSame($level, self::level($db));
        $this->assertSame([], $db->createCommand('SELECT v FROM t')->queryColumn());
    }

    #[DataProvider('provideReasons')]
    public function testDescribe(string|Throwable $reason, string $expected): void
    {
        $this->assertSame($expected, TransactionFailure::describe($reason));
    }

    /**
     * @return array<string, array{string|Throwable, string}>
     */
    public static function provideReasons(): array
    {
        return [
            'message' => ['Could not save', 'Could not save'],
            'exception' => [new RuntimeException('Boom'), 'Catch RuntimeException, message=Boom'],
        ];
    }

    public function testThrowsWithoutTransaction(): void
    {
        $db = new class extends BaseConnection {
            #[Override]
            public function getTransaction(): ?Transaction
            {
                return null;
            }
        };

        $this->expectException(LogicException::class);
        TransactionFailure::rollBack($db, 'Could not save', __METHOD__);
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
}
