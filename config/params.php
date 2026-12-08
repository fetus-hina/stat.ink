<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

$tryLoad = static fn (string $path, $default = null): mixed => file_exists($path) && is_file($path) && is_readable($path) ? require $path : $default;

// The config is read before the request component exists (and also by the console)
$isOfficialStatink = ($_SERVER['HTTP_HOST'] ?? 'stat.ink') === 'stat.ink';
$isProductionDB = false;
if ($isOfficialStatink) {
    if ($db = $tryLoad(__DIR__ . '/db.php')) {
        $isProductionDB = str_ends_with($db['dsn'], 'dbname=statink');
    }
}

return [
    'adminEmail' => 'admin@example.com',
    'agentRequirements' => require __DIR__ . '/agent-requirements.php',
    'assetRevision' => $tryLoad(__DIR__ . '/asset-revision.php'),
    'cloudflareTurnstile' => $tryLoad(__DIR__ . '/cloudflare/turnstile.php'),
    'discord' => require __DIR__ . '/discord.php',
    'discordInviteCode' => 'DyWTsKRNvT',
    'gitRevision' => $tryLoad(__DIR__ . '/git-revision.php'),
    'google' => require __DIR__ . '/google.php',
    'lepton' => require __DIR__ . '/lepton.php',
    'minimumPHP' => '8.4.0',
    'notifyEmail' => 'noreply@stat.ink',
    'twitter' => require __DIR__ . '/twitter.php',
    'useAvatarStatsInk' => $isOfficialStatink,
    'useImgStatInk' => $isOfficialStatink,
    'useS3ImgGen' => $isOfficialStatink && $isProductionDB,
];
