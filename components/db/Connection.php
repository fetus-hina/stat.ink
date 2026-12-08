<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\db;

use Closure;
use Throwable;
use Yii;
use yii\db\Transaction;

use function in_array;

final class Connection extends \yii\db\Connection
{
    public function setTimezone(string $timeZone): void
    {
        $this->createCommand(
            $this->createCommand('SET TIMEZONE TO :tz')
                ->bindValue(':tz', $timeZone)
                ->rawSql,
        )->execute();
    }

    /**
     * Runs the callback in a transaction, and rolls it back when the result matches $rollBack
     *
     * @template T
     * @param callable(static, Transaction): T $callback
     * @param array<mixed>|(Closure(T): bool)|null $rollBack The results to roll back on, or a
     *   predicate of the result; [false, null] by default
     * @return T
     */
    public function transactionEx(
        callable $callback,
        array|Closure|null $rollBack = null,
        ?string $isolationLevel = null,
    ): mixed {
        $transaction = $this->beginTransaction($isolationLevel);
        $level = $transaction->level;
        try {
            $result = $callback($this, $transaction);
            if ($transaction->isActive && $transaction->level === $level) {
                if (self::isRollBackResult($result, $rollBack ?? [false, null])) {
                    $transaction->rollBack();
                } else {
                    $transaction->commit();
                }
            }

            return $result;
        } catch (Throwable $e) {
            $this->rollbackTransactionOnLevel($transaction, $level);
            throw $e;
        }
    }

    /**
     * Whether transactionEx() rolls back the transaction for the result
     *
     * A list is compared with the result strictly and never called, even when it looks like a
     * callable such as [class, method].
     *
     * @template T
     * @param T $result
     * @param array<mixed>|(Closure(T): bool) $rollBack
     */
    public static function isRollBackResult(mixed $result, array|Closure $rollBack): bool
    {
        return $rollBack instanceof Closure
            ? $rollBack($result) === true
            : in_array($result, $rollBack, true);
    }

    private function rollbackTransactionOnLevel(Transaction $transaction, int $level): void
    {
        if ($transaction->isActive && $transaction->level === $level) {
            try {
                $transaction->rollBack();
            } catch (Throwable $e) {
                Yii::error($e, __METHOD__);
            }
        }
    }
}
