<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\api\v3\s3s\usage;

use TypeError;
use app\components\helpers\TypeHelper;

use function strcmp;
use function version_compare;

/**
 * The battles and users of a version of s3s on a day
 */
final readonly class UsageRow
{
    /**
     * @param string $date The day, Y-m-d in UTC
     */
    public function __construct(
        public string $date,
        public string $version,
        public int $battles,
        public int $users,
    ) {
    }

    /**
     * @param array<mixed> $row
     * @throws TypeError
     */
    public static function fromRow(array $row): self
    {
        return new self(
            date: TypeHelper::string($row['date']),
            version: TypeHelper::string($row['version']),
            battles: TypeHelper::int($row['battles']),
            users: TypeHelper::int($row['users']),
        );
    }

    /**
     * Orders by the date and then by the version
     */
    public static function compare(self $a, self $b): int
    {
        return strcmp($a->date, $b->date)
            ?: version_compare($a->version, $b->version)
            ?: strcmp($a->version, $b->version);
    }
}
