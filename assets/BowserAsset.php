<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\web\AssetBundle;

use function preg_match;
use function str_starts_with;
use function strlen;
use function substr;

final class BowserAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@node/bowser';
    #[Override]
    public $js = [
        'es5.js',
    ];
    #[Override]
    public $depends = [
    ];

    #[Override]
    public function init(): void
    {
        parent::init();
        $this->publishOptions['filter'] = [$this, 'filterIsUsableAssets'];
    }

    public function filterIsUsableAssets(string $path): bool
    {
        $prefix = Yii::getAlias(TypeHelper::string($this->sourcePath));
        if (!str_starts_with($path, $prefix)) {
            return false;
        }

        $path = substr($path, strlen($prefix) + 1); // /path/to/es5.js => es5.js
        if ($path === 'LICENSE') {
            return true;
        }

        return (bool)preg_match('![^/]+\.js$!i', $path);
    }
}
