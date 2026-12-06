<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\assets\Spl2AbilityAsset;
use yii\base\Widget;
use yii\helpers\Html;
use yii\web\AssetBundle;

use function array_merge_recursive;
use function sprintf;

final class AbilityIcon extends Widget
{
    public ?string $icon = null;
    public AssetBundle $asset;
    /**
     * @var array<string, mixed>
     */
    public array $contentOptions = [];

    /**
     * @param array<string, mixed> $contentOptions
     */
    public static function spl2(string $icon, array $contentOptions = []): string
    {
        return static::widget([
            'icon' => $icon,
            'asset' => Spl2AbilityAsset::register(Yii::$app->view),
            'contentOptions' => $contentOptions,
        ]);
    }

    #[Override]
    public function run(): string
    {
        return Html::img(
            Yii::$app->assetManager->getAssetUrl(
                $this->asset,
                sprintf('%s.png', $this->icon),
            ),
            array_merge_recursive([
                'id' => $this->id,
                'class' => [
                    'ability',
                    'ability-' . $this->icon,
                ],
            ], $this->contentOptions),
        );
    }
}
