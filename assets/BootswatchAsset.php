<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use yii\base\InvalidConfigException;
use yii\bootstrap\BootstrapPluginAsset;
use yii\web\AssetBundle;

use function in_array;

final class BootswatchAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@node/bootswatch';
    #[Override]
    public $css = [];
    #[Override]
    public $depends = [
        BootstrapPluginAsset::class,
    ];
    private string $theme;

    #[Override]
    public function init(): void
    {
        parent::init();

        if (!isset($this->theme)) {
            $this->setTheme('cerulean');
        }
    }

    public function setTheme(string $theme): self
    {
        if (!static::isValidTheme($theme)) {
            throw new InvalidConfigException("Invalid theme: {$theme}");
        }

        $this->theme = $theme;
        $this->css = [
            "{$theme}/bootstrap.min.css",
        ];

        return $this;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public static function isValidTheme(string $theme): bool
    {
        $list = [
            'cerulean',
            'cosmo',
            'cyborg',
            'darkly',
            'flatly',
            'journal',
            'lumen',
            'paper',
            'readable',
            'sandstone',
            'simplex',
            'slate',
            'spacelab',
            'superhero',
            'united',
            'yeti',
        ];

        return !!in_array($theme, $list, true);
    }
}
