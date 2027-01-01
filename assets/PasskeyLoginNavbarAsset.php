<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;
use yii\web\YiiAsset;

final class PasskeyLoginNavbarAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    #[Override]
    public $css = [
        'passkey-login.css',
    ];

    #[Override]
    public $js = [
        'passkey-login-navbar.js',
    ];

    #[Override]
    public $depends = [
        ApiFetchAsset::class,
        FontAwesomeAsset::class,
        JqueryAsset::class,
        YiiAsset::class,
    ];
}
