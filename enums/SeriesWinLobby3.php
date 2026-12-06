<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\enums;

/**
 * The Splatoon 3 lobbies whose series wins the badges count; the values are the keys of lobby3
 */
enum SeriesWinLobby3: string
{
    case BankaraChallenge = 'bankara_challenge';
    case Xmatch = 'xmatch';
}
