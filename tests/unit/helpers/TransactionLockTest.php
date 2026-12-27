<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use LogicException;
use Override;
use Yii;
use app\components\helpers\db\TransactionLock;
use yii\base\Event;
use yii\db\Connection;

use function hrtime;

final class TransactionLockTest extends Unit
{
    private Connection $db1;
    private Connection $db2;

    #[Override]
    protected function _before(): void
    {
        // A session never conflicts with its own locks
        $this->db1 = self::createSession();
        $this->db2 = self::createSession();
    }

    #[Override]
    protected function _after(): void
    {
        foreach ([$this->db1, $this->db2] as $db) {
            $db->transaction?->rollBack();
            $db->close();
        }
    }

    public function testTheLockIsHeldUntilCommit(): void
    {
        $transaction = $this->db1->beginTransaction();
        $this->db2->beginTransaction();

        $this->assertTrue(TransactionLock::acquire($this->db1, __METHOD__));
        $this->assertFalse(TransactionLock::acquire($this->db2, __METHOD__));

        $transaction->commit();
        $this->assertTrue(TransactionLock::acquire($this->db2, __METHOD__));
    }

    public function testTheLockIsReleasedByRollBack(): void
    {
        $transaction = $this->db1->beginTransaction();
        $this->db2->beginTransaction();

        $this->assertTrue(TransactionLock::acquire($this->db1, __METHOD__));
        $transaction->rollBack();
        $this->assertTrue(TransactionLock::acquire($this->db2, __METHOD__));
    }

    public function testLocksOfOtherNamesAreIndependent(): void
    {
        $this->db1->beginTransaction();
        $this->db2->beginTransaction();

        $this->assertTrue(TransactionLock::acquire($this->db1, __METHOD__ . '#1'));
        $this->assertTrue(TransactionLock::acquire($this->db2, __METHOD__ . '#2'));
    }

    public function testWaitsForTheTimeout(): void
    {
        $this->db1->beginTransaction();
        $this->db2->beginTransaction();
        $this->assertTrue(TransactionLock::acquire($this->db1, __METHOD__));

        $startedAt = hrtime(true);
        $this->assertFalse(TransactionLock::acquire($this->db2, __METHOD__, 1));
        $this->assertGreaterThanOrEqual(1_000_000_000, hrtime(true) - $startedAt);
    }

    public function testThrowsWithoutTransaction(): void
    {
        $this->expectException(LogicException::class);
        (void)TransactionLock::acquire($this->db1, __METHOD__);
    }

    private static function createSession(): Connection
    {
        $db = clone Yii::$app->db;
        // Codeception shares a PDO and its transaction among the connections in the handler of the class, which is
        // not called once the event is handled
        $db->on(Connection::EVENT_AFTER_OPEN, static function (Event $event): void {
            $event->handled = true;
        });
        return $db;
    }
}
