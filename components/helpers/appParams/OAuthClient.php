<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\appParams;

/**
 * The credentials of an external login service, from the application params
 */
final readonly class OAuthClient
{
    /**
     * @param bool $enabled Whether the login is enabled and has the credentials to work
     * @param string $clientId The client ID (the consumer key of Twitter)
     * @param string $clientSecret The client secret (the consumer secret of Twitter)
     */
    public function __construct(
        public bool $enabled,
        public string $clientId,
        public string $clientSecret,
    ) {
    }
}
