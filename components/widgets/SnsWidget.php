<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Closure;
use Override;
use RuntimeException;
use Yii;
use app\assets\PermalinkDialogAsset;
use app\components\helpers\TypeHelper;
use jp3cki\yii2\twitter\widget\TweetButton;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Url;

use function implode;
use function lcfirst;
use function pathinfo;
use function preg_last_error_msg;
use function preg_match;
use function preg_replace_callback;
use function strtolower;
use function vsprintf;

use const PATHINFO_EXTENSION;

/**
 * @property-write string $tweetText Forwarded to TweetButton::$text
 */
final class SnsWidget extends Widget
{
    #[Override]
    public static $autoIdPrefix = 'sns-';
    public string $template;

    public TweetButton $tweetButton;
    /**
     * @var string|array<mixed>|null
     */
    public string|array|null $imageUrl = null;
    /**
     * @var string|array<mixed>|null
     */
    public string|array|null $feedUrl = null;
    /**
     * @var string|array<mixed>|null
     */
    public string|array|null $jsonUrl = null;

    private bool $initialized = false;

    #[Override]
    public function init(): void
    {
        if ($this->initialized) {
            return;
        }
        $this->initialized = true;

        parent::init();

        $this->template = Html::tag(
            'div',
            implode(' ', [
                '{tweet}',
                '{permalink}',
                '{image}',
                '{feed}',
                '{json}',
            ]),
            [
                'id' => '{id}',
                'class' => [
                    'sns',
                ],
            ],
        );
        $this->tweetButton = Yii::createObject([
            'class' => TweetButton::class,
        ]);

        $this->view->registerCss(
            vsprintf('#%s .label{%s}', [
                $this->id,
                Html::cssStyleFromArray([
                    'cursor' => 'pointer',
                    'display' => 'inline-block',
                    'font-size' => '11px',
                    'font-weight' => '500',
                    'height' => '20px',
                    'padding' => '5px 8px 3px 6px',
                    'vertical-align' => 'top',
                ]),
            ]),
        );
    }

    #[Override]
    public function __set($key, $value): void
    {
        $this->init();
        if (preg_match('/^tweet(.+)$/', $key, $match) === 1) {
            $attr = lcfirst($match[1]);
            Yii::configure($this->tweetButton, [$attr => $value]);
        } else {
            parent::__set($key, $value);
        }
    }

    #[Override]
    public function run(): string
    {
        $replace = [
            'feed' => fn (): ?string => $this->procFeed(),
            'id' => $this->id,
            'image' => fn (): ?string => $this->procImage(),
            'json' => fn (): ?string => $this->procJson(),
            'permalink' => fn (): ?string => $this->procPermaLink(),
            'tweet' => fn (): ?string => $this->tweetButton->run(),
        ];
        return preg_replace_callback(
            '/\{(\w+)\}/',
            static function (array $match) use ($replace): string {
                if (isset($replace[$match[1]])) {
                    $value = $replace[$match[1]];
                    return (string)($value instanceof Closure ? $value() : $value);
                }

                return $match[0];
            },
            $this->template,
        ) ?? throw new RuntimeException(preg_last_error_msg());
    }

    protected function procPermaLink(): ?string
    {
        PermalinkDialogAsset::register($this->view);
        $id = $this->id . '-permalink';
        $this->view->registerCss(
            vsprintf('body[data-theme="default"] .label-permalink:hover{%s}', [
                Html::cssStyleFromArray([
                    'background-color' => '#1b3a63',
                ]),
            ]),
        );
        return Html::tag(
            'span',
            implode(' ', [
                Icon::permalink(),
                Html::encode(Yii::t('app', 'Permalink')),
            ]),
            [
                'id' => $id,
                'class' => [
                    'auto-tooltip',
                    'label',
                    'label-permalink',
                    'label-success',
                ],
                'data' => [
                    'dialog-title' => Yii::t('app', 'Permalink'),
                    'dialog-hint' => Yii::t('app', 'Please copy this URL:'),
                ],
            ],
        );
    }

    protected function procFeed(): ?string
    {
        $id = $this->id . '-feed';
        if (TypeHelper::isBlankOrEmptyArray($this->feedUrl)) {
            return null;
        }
        $this->view->registerCss(
            vsprintf('.label-feed{%s}.label-feed[href]:hover{%s}', [
                Html::cssStyleFromArray([
                    'background-color' => '#ff7010',
                ]),
                Html::cssStyleFromArray([
                    'background-color' => '#dc5800',
                ]),
            ]),
        );
        return Html::tag(
            'a',
            Icon::feed(),
            [
                'id' => $id,
                'class' => [
                    'auto-tooltip',
                    'label',
                    'label-feed',
                    'label-warning',
                ],
                'href' => Url::to($this->feedUrl),
            ],
        );
    }

    protected function procJson(): ?string
    {
        $id = $this->id . '-json';
        if (TypeHelper::isBlankOrEmptyArray($this->jsonUrl)) {
            return null;
        }
        return Html::tag(
            'a',
            Icon::apiJson(),
            [
                'class' => ['auto-tooltip', 'label', 'label-default'],
                'href' => Url::to($this->jsonUrl),
                'id' => $id,
                'rel' => 'nofollow',
                'target' => '_blank',
                'type' => 'application/json',
            ],
        );
    }

    protected function procImage(): ?string
    {
        $id = $this->id . '-image';
        if (TypeHelper::isBlankOrEmptyArray($this->imageUrl)) {
            return null;
        }

        $imageUrl = Url::to($this->imageUrl);

        $contentType = match (strtolower(pathinfo($imageUrl, PATHINFO_EXTENSION))) {
            'avif' => 'image/avif',
            'gif' => 'image/gif',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => null,
        };

        return Html::tag(
            'a',
            Icon::image(),
            [
                'class' => ['auto-tooltip', 'label', 'label-default'],
                'href' => Url::to($this->imageUrl),
                'id' => $id,
                'rel' => 'nofollow',
                'target' => '_blank',
                'type' => $contentType,
            ],
        );
    }
}
