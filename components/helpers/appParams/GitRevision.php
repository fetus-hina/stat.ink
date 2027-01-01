<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\appParams;

use DateTimeImmutable;

/**
 * The revision of the deployed code, from the application params
 */
final readonly class GitRevision
{
    public function __construct(
        public string $longHash,
        public string $shortHash,
        public ?DateTimeImmutable $lastCommitted,
    ) {
    }
}
