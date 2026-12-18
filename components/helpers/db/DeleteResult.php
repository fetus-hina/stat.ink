<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\db;

/**
 * Reads the result of ActiveRecord::delete()
 */
final class DeleteResult
{
    /**
     * Returns whether delete() removed the row
     *
     * delete() gives false when it fails or a beforeDelete() handler stops it, and 0 when it finds
     * no row to delete (or the optimistic lock refuses it without an exception).
     */
    public static function isDeleted(int|false $result): bool
    {
        return $result !== false && $result !== 0;
    }
}
