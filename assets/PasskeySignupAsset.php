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
use yii\widgets\ActiveFormAsset;

final class PasskeySignupAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';

    #[Override]
    public $js = [
        'passkey-signup.js',
    ];

    #[Override]
    public $depends = [
        ActiveFormAsset::class,
        ApiFetchAsset::class,
        JqueryAsset::class,
        YiiAsset::class,
    ];
}
