<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\battle;

use Override;
use RuntimeException;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\widgets\Icon;
use yii\base\Widget;
use yii\bootstrap\Html;

use function implode;
use function preg_last_error_msg;
use function preg_replace_callback;

final class PanelListWidget extends Widget
{
    public string $panelClass = 'panel panel-default';
    public string $template;
    /**
     * @var array<mixed>
     */
    public array $models = [];
    public ?string $title = null;
    /**
     * @var string|array<mixed>|null
     */
    public string|array|null $titleLink = null;
    public ?string $titleLinkText = null;
    /**
     * @var string|array<mixed>|null
     */
    public string|array|null $feedLink = null;
    public string $emptyText;
    /**
     * @var class-string<Widget>
     */
    public string $itemClass;

    #[Override]
    public function init(): void
    {
        parent::init();
        if (!isset($this->template)) {
            $this->template = Html::tag(
                'div',
                implode('', [
                    Html::tag('div', '{title}{titleLink}{feedLink}', ['class' => 'panel-heading']),
                    '{list}',
                ]),
                ['class' => '{panelClass}'],
            );
        }
        if (!isset($this->emptyText)) {
            $this->emptyText = Html::tag(
                'div',
                Html::tag(
                    'p',
                    Html::encode(Yii::t('app', 'No Data')),
                ),
                ['class' => 'panel-body'],
            );
        }
        if (!isset($this->itemClass)) {
            $this->itemClass = PanelListItemWidget::class;
        }
    }

    #[Override]
    public function run(): string
    {
        $replace = [
            '{title}' => Html::encode($this->title ?? ''),
            '{titleLink}' => $this->renderTitleLink(),
            '{feedLink}' => $this->renderFeedLink(),
            '{panelClass}' => $this->panelClass,
            '{list}' => $this->renderList(),
        ];
        return preg_replace_callback(
            '/\{\w+\}/',
            static fn (array $match): string => $replace[$match[0]] ?? $match[0],
            $this->template,
        ) ?? throw new RuntimeException(preg_last_error_msg());
    }

    protected function renderList(): string
    {
        $ret = [];
        foreach ($this->models as $model) {
            $tmp = $this->itemClass::widget(['model' => $model]);
            if ($tmp !== '') {
                $ret[] = $tmp;
            }
        }
        if ($ret !== []) {
            return Html::tag(
                'table',
                implode('', $ret),
                ['class' => 'table'],
            );
        }
        return $this->emptyText;
    }

    protected function renderTitleLink(): string
    {
        if (
            $this->titleLink === null ||
            $this->titleLink === '' ||
            $this->titleLink === [] ||
            TypeHelper::isBlank($this->titleLinkText)
        ) {
            return '';
        }
        return Html::a(
            implode(' ', [
                Icon::search(),
                Html::encode($this->titleLinkText),
            ]),
            $this->titleLink,
            [
                'class' => 'pull-right btn btn-default btn-xs',
                'data' => [
                    'pjax' => '0',
                ],
            ],
        );
    }

    protected function renderFeedLink(): string
    {
        if (TypeHelper::isBlankOrEmptyArray($this->feedLink)) {
            return '';
        }
        return Html::a(
            Icon::feedFilled(),
            $this->feedLink,
            [
                'class' => 'pull-right btn btn-default btn-xs auto-tooltip',
                'data' => [
                    'pjax' => '0',
                ],
                'rel' => 'nofollow',
                'style' => [
                    'margin-right' => '4px',
                ],
                'title' => 'RSS',
                'type' => 'application/rss+xml',
            ],
        );
    }
}
