<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\appParams;

/**
 * The keys of Cloudflare Turnstile, from the application params
 */
final readonly class CloudflareTurnstile
{
    public function __construct(
        public string $siteKey,
        public string $secretKey,
    ) {
    }
}
