<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets\s3PixelIcons;

use Override;

final class SalmonBossIconAsset extends AssetBundle
{
    /**
     * @var string
     */
    #[Override]
    public $sourcePath = '@s3-pixel-icons/Salmon Run Bosses';

    /**
     * @var array<string, string|string[]>
     */
    #[Override]
    public array $fileNameMap = [
        'Big Shot.png' => 'tekkyu.png',
        'Cohozuna.png' => 'yokozuna.png',
        'Drizzler.png' => 'koumori.png',
        'Fish Stick.png' => 'hashira.png',
        'Flipper Flopper.png' => 'diver.png',
        'Flyfish.png' => 'katapad.png',
        'Goldie.png' => 'kin_shake.png',
        'Griller.png' => 'grill.png',
        'Gusher.png' => 'doro_shake.png',
        'Horrorboros.png' => 'tatsu.png',
        'Maws.png' => 'mogura.png',
        'Megalodontia.png' => 'jaw.png',
        'Scrapper.png' => 'teppan.png',
        'Slammin\' Lid.png' => 'nabebuta.png',
        'Steel Eel.png' => 'hebi.png',
        'Steelhead.png' => 'bakudan.png',
        'Stinger.png' => 'tower.png',
        'Triumvirate.png' => 'rengo.png',
    ];
}
