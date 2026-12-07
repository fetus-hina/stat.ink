<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\db;

use Exception;
use Throwable;
use Yii;
use yii\db\Transaction;

use function call_user_func;
use function in_array;
use function is_array;
use function is_callable;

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
     * @param array<mixed>|callable(T, static): bool|null $rollBack
     * @return T
     */
    public function transactionEx(
        callable $callback,
        array|callable|null $rollBack = null,
        ?string $isolationLevel = null,
    ): mixed {
        if ($rollBack === null) {
            $rollBack = [false, null];
        }

        $transaction = $this->beginTransaction($isolationLevel);
        $level = $transaction->level;
        try {
            $result = call_user_func($callback, $this, $transaction);
            if ($transaction->isActive && $transaction->level === $level) {
                if (
                    is_array($rollBack) &&
                    !is_callable($rollBack) &&
                    in_array($result, $rollBack, true)
                ) {
                    $transaction->rollBack();
                    return $result;
                } elseif (
                    is_callable($rollBack) &&
                    call_user_func($rollBack, $result, $this) === true
                ) {
                    $transaction->rollBack();
                    return $result;
                } else {
                    $transaction->commit();
                    return $result;
                }
            }
        } catch (Exception $e) {
            $this->rollbackTransactionOnLevel($transaction, $level);
            throw $e;
        } catch (Throwable $e) {
            $this->rollbackTransactionOnLevel($transaction, $level);
            throw $e;
        }

        return $result;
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
