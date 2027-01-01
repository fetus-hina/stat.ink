<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\site\license;

/**
 * The license of stat.ink or of a software it uses
 */
final readonly class License
{
    /**
     * @param string $html The license as HTML
     */
    public function __construct(
        public string $name,
        public string $html,
    ) {
    }
}
