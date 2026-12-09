<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * Where the name of a passkey provider came from; the values are stored in passkey_aaguid.source
 */
enum PasskeyAaguidSource: string
{
    /**
     * FIDO Convenience Metadata Service, which takes precedence
     */
    case Cmds = 'cmds';

    /**
     * The legacy community list (passkeydeveloper/passkey-authenticator-aaguids)
     */
    case Community = 'community';
}
