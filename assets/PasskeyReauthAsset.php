<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;
use yii\web\YiiAsset;

final class PasskeyReauthAsset extends AssetBundle
{
    /**
     * @var string
     */
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    /**
     * @var list<string>
     */
    #[Override]
    public $js = [
        'passkey-reauth.js',
    ];

    /**
     * @var list<class-string<AssetBundle>>
     */
    #[Override]
    public $depends = [
        ApiFetchAsset::class,
        JqueryAsset::class,
        YiiAsset::class,
    ];
}
