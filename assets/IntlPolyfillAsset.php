<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use Yii;
use yii\web\AssetBundle;

use function http_build_query;
use function implode;

final class IntlPolyfillAsset extends AssetBundle
{
    #[Override]
    public $basePath = '@webroot';
    #[Override]
    public $baseUrl = '@web';
    #[Override]
    public $js = [];

    #[Override]
    public function init(): void
    {
        parent::init();

        $features = [];
        $features[] = 'Intl.~locale.en-US';
        $features[] = 'Intl.~locale.en';
        $features[] = 'Intl.~locale.' . Yii::$app->getLocale();

        $this->js[] = 'https://cdn.polyfill.io/v2/polyfill.min.js?' . http_build_query(
            ['features' => implode(',', $features)],
            '',
            '&',
        );
    }
}
