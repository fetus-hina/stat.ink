<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\DbTransaction;

use app\components\db\Connection;
use yii\db\Connection as BaseConnection;
use yii\db\Transaction;

use function PHPStan\Testing\assertType;

function run(BaseConnection $base, Connection $db, int $i, ?string $s, bool $b): void
{
    // transaction() returns what the callback returns
    assertType('int', $base->transaction(fn (BaseConnection $db): int => $i));
    assertType('string|null', $db->transaction(fn (): ?string => $s));
    assertType('array{a: int}', $base->transaction(function () use ($i): array {
        return ['a' => $i];
    }));

    // The callback receives the connection
    $base->transaction(function ($conn): void {
        assertType('yii\db\Connection', $conn);
    });

    // transactionEx() too, with or without the rollback condition
    assertType('bool', $db->transactionEx(fn (): bool => $b));
    assertType('int', $db->transactionEx(fn (): int => $i, [0]));
    assertType('int', $db->transactionEx(fn (): int => $i, fn (int $result): bool => $result === 0));

    // Its callback receives the connection and the transaction
    $db->transactionEx(function ($conn, $transaction): void {
        assertType('app\components\db\Connection', $conn);
        assertType('yii\db\Transaction', $transaction);
    });
}
