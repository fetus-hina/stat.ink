<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\db;

use LogicException;
use Throwable;
use Yii;
use yii\db\Connection;

use function vsprintf;

/**
 * Ends the current transaction of a task that failed
 */
final class TransactionFailure
{
    /**
     * Logs why the task failed, rolls back the current transaction and returns false
     *
     * @throws LogicException when the connection has no active transaction
     */
    public static function rollBack(Connection $db, string|Throwable $reason, string $category): false
    {
        Yii::error(self::describe($reason), $category);

        ($db->transaction ?? throw new LogicException('No active transaction'))
            ->rollBack();

        return false;
    }

    /**
     * Returns the log message of why a task failed
     */
    public static function describe(string|Throwable $reason): string
    {
        return $reason instanceof Throwable
            ? vsprintf('Catch %s, message=%s', [$reason::class, $reason->getMessage()])
            : $reason;
    }

    private function __construct()
    {
    }
}
