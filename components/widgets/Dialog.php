<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Stringable;
use Yii;
use app\assets\FlexboxAsset;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\bootstrap\BootstrapPluginAsset;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

use function implode;
use function is_string;

class Dialog extends Widget implements Stringable
{
    public const string FOOTER_OK = '{ok}';
    public const string FOOTER_CLOSE = '{close}';
    public const string SIZE_SMALL = 'modal-sm';
    public const string SIZE_MEDIUM = '';
    public const string SIZE_LARGE = 'modal-lg';

    public ?string $title = null;
    public bool $hasClose = true;
    public ?string $body = null;
    public string|false|null $footer = null;
    public bool $fade = true;
    public bool $verticalCenter = false;
    public string $size = self::SIZE_MEDIUM;
    public string $titleFormat = 'text';
    /**
     * @var array<string, mixed>
     */
    public array $headerOptions = [];
    public bool $wrapBody = true;

    #[Override]
    public function __toString(): string
    {
        return $this->run();
    }

    #[Override]
    public function run(): string
    {
        BootstrapAsset::register($this->view);
        BootstrapPluginAsset::register($this->view);
        FlexboxAsset::register($this->view);

        return implode('', [
            $this->renderBeginModal(),
            $this->renderHeader(),
            $this->renderBody(),
            $this->renderFooter(),
            $this->renderEndModal(),
        ]);
    }

    protected function renderBeginModal(): string
    {
        return implode('', [
            Html::beginTag('div', [
                'id' => $this->id,
                'class' => [
                    'modal',
                    $this->fade ? 'fade' : '',
                ],
                'tabindex' => '-1',
                'role' => 'dialog',
            ]),
            Html::beginTag('div', [
                'class' => [
                    'modal-dialog',
                    $this->verticalCenter ? 'modal-dialog-center' : '',
                    $this->size,
                ],
                'role' => 'document',
            ]),
            Html::beginTag('div', [
                'class' => 'modal-content',
            ]),
        ]);
    }

    protected function renderEndModal(): string
    {
        return Html::endTag('div') . Html::endTag('div') . Html::endTag('div');
    }

    protected function renderHeader(): string
    {
        $options = $this->headerOptions;
        $tag = ArrayHelper::getValue($options, 'tag', 'h4');
        $tag = is_string($tag) || $tag === false || $tag === null ? $tag : 'h4';
        $classes = (array)ArrayHelper::getValue($options, 'class', []);
        $classes[] = 'modal-title';
        $options['class'] = $classes;
        unset($options['tag']);

        return Html::tag(
            'div',
            Html::tag(
                'div',
                implode('', [
                    Html::tag(
                        $tag,
                        Yii::$app->formatter->format((string)$this->title, $this->titleFormat),
                        $options,
                    ),
                    $this->hasClose
                        ? Html::tag(
                            'button',
                            Icon::close(),
                            [
                                'type' => 'button',
                                'class' => 'close',
                                'data-dismiss' => 'modal',
                                'aria-label' => Yii::t('app', 'Close'),
                            ],
                        )
                        : '',
                ]),
                ['class' => 'd-flex justify-content-between'],
            ),
            ['class' => 'modal-header'],
        );
    }

    protected function renderBody(): string
    {
        return $this->wrapBody
            ? Html::tag('div', $this->body ?? '', ['class' => 'modal-body'])
            : $this->body ?? '';
    }

    protected function renderFooter(): string
    {
        if ($this->footer === null || $this->footer === false) {
            return '';
        }

        $footer = (string)$this->footer;
        if ($footer === static::FOOTER_OK) {
            $footer = Html::tag(
                'button',
                Icon::ok() . ' ' . Html::encode(Yii::t('app', 'OK')),
                [
                    'type' => 'button',
                    'class' => 'btn btn-default',
                    'data-dismiss' => 'modal',
                ],
            );
        } elseif ($footer === static::FOOTER_CLOSE) {
            $footer = Html::tag(
                'button',
                Icon::close() . ' ' . Html::encode(Yii::t('app', 'Close')),
                [
                    'type' => 'button',
                    'class' => 'btn btn-default',
                    'data-dismiss' => 'modal',
                ],
            );
        }

        return Html::tag('div', $footer, ['class' => 'modal-footer']);
    }
}
