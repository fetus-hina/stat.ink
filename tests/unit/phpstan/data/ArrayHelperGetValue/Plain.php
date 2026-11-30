<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperGetValue;

class Plain
{
    public function __construct(
        public int $count,
        private string $secret,
    ) {
    }

    public function getSecret(): string
    {
        return $this->secret;
    }
}
