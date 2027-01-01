<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\db;

use LogicException;
use NoDiscard;
use yii\db\Connection;

use function hrtime;
use function usleep;

/**
 * A lock that belongs to the current transaction
 *
 * PostgreSQL releases it when the transaction ends, so the next holder always sees the rows that the previous one
 * committed. A lock of Mutex or CriticalSection that is released in a transaction does not guarantee that.
 */
final class TransactionLock
{
    private const int RETRY_INTERVAL_USEC = 50_000;

    /**
     * Waits up to $timeout seconds for the lock, and returns whether the transaction got it
     *
     * @throws LogicException when the connection has no active transaction
     */
    #[NoDiscard('the work must not be done without the lock')]
    public static function acquire(Connection $db, string $name, int $timeout = 0): bool
    {
        if ($db->transaction === null) {
            throw new LogicException('No active transaction');
        }

        $deadline = hrtime(true) + $timeout * 1_000_000_000;
        while (!self::tryAcquire($db, $name)) {
            if (hrtime(true) >= $deadline) {
                return false;
            }

            usleep(self::RETRY_INTERVAL_USEC);
        }

        return true;
    }

    private static function tryAcquire(Connection $db, string $name): bool
    {
        return (bool)$db
            ->createCommand('SELECT pg_try_advisory_xact_lock(hashtextextended(:name, 0))', [':name' => $name])
            ->queryScalar();
    }

    private function __construct()
    {
    }
}
