<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use Yii;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\web\AssetBundle;

final class IrasutoyaAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/irasutoya';
    #[Override]
    public $css = [];
    #[Override]
    public $js = [];

    /**
     * @param array<string, mixed> $options
     */
    public function img(string $file, array $options = []): string
    {
        return Html::img(
            Yii::$app->assetManager->getAssetUrl($this, $file),
            ArrayHelper::merge([
                'style' => [
                    'height' => '1em',
                    'width' => 'auto',
                ],
            ], $options),
        );
    }
}
