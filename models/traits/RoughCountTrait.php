<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Throwable;
use app\attributes\InjectTo;
use app\models\Battle;
use app\models\Battle2;
use app\models\Salmon2;
use app\models\User;
use yii\db\Query;

use function filter_var;
use function is_int;

use const FILTER_VALIDATE_INT;

/**
 * Counts the rows roughly, by the last value of the ID sequence of the table
 *
 * Counting a large table is slow, while the sequence is the number of the rows ever inserted.
 */
#[InjectTo([Battle::class, Battle2::class, Salmon2::class, User::class])]
trait RoughCountTrait
{
    /**
     * Returns the last value of the ID sequence, or null if it cannot be read
     */
    public static function getRoughCount(): ?int
    {
        try {
            $count = filter_var(
                new Query()
                    ->select('[[last_value]]')
                    ->from('{{' . static::tableName() . '_id_seq}}')
                    ->scalar(),
                FILTER_VALIDATE_INT,
            );
            if (is_int($count)) {
                return $count;
            }
        } catch (Throwable $e) {
        }

        return null;
    }
}
