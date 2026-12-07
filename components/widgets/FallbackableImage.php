<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\assets\FallbackableImageAsset;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

use function array_filter;
use function array_first;
use function array_map;
use function array_merge;
use function count;
use function vsprintf;

final class FallbackableImage extends Widget
{
    /**
     * @var string|array<string|null>
     */
    public string|array $srcs = [];
    /**
     * @var array<string, mixed>
     */
    public array $options = [];

    #[Override]
    public function run(): string
    {
        $srcs = array_map(
            static fn (string $url): string => Url::to($url, true),
            array_filter(
                (array)$this->srcs,
                static fn (?string $url): bool => $url !== null,
            ),
        );

        if ($this->srcs === [] || $this->srcs === '') {
            return '';
        }

        if (count($srcs) === 1) {
            return Html::img(
                array_first($srcs),
                array_merge(
                    $this->options,
                    ['id' => $this->id],
                ),
            );
        }

        FallbackableImageAsset::register($this->view);
        $this->view->registerJs(vsprintf('jQuery(%s).fallbackableImage(%s);', [
            Json::encode('#' . $this->id),
            Json::encode(array_map(Yii::getAlias(...), $srcs)),
        ]));

        return Html::img(
            'data:image/gif;base64,R0lGODlhAQABAGAAACH5BAEKAP8ALAAAAAABAAEAAAgEAP8FBAA7',
            array_merge(
                $this->options,
                ['id' => $this->id],
            ),
        );
    }
}
