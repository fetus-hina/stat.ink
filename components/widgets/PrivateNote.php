<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\assets\FontAwesomeAsset;
use app\assets\PrivateNoteAsset;
use app\components\helpers\TypeHelper;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\helpers\Html;
use yii\i18n\Formatter;

use function is_array;

/**
 * @property-read string $buttonId
 * @property-read string $textId
 */
final class PrivateNote extends Widget
{
    public ?string $text = null;
    /**
     * The config uses the class key. __class? is listed only so that the type matches the parameter
     * of Yii::createObject(), which also accepts it; without it, the unsealed shape would allow any
     * value for __class.
     *
     * @var Formatter|array{class: class-string<Formatter>, __class?: class-string<Formatter>, ...}|null
     */
    public Formatter|array|null $formatter = null;

    #[Override]
    public function init(): void
    {
        parent::init();

        if ($this->formatter === null) {
            $this->formatter = Yii::$app->formatter;
        }

        if (is_array($this->formatter)) {
            $this->formatter = Yii::createObject($this->formatter);
        }
    }

    #[Override]
    public function run(): string
    {
        return Html::tag(
            'div',
            $this->renderButton() . $this->renderText(),
            ['id' => $this->id],
        );
    }

    protected function renderButton(): string
    {
        BootstrapAsset::register($this->view);
        FontAwesomeAsset::register($this->view);
        PrivateNoteAsset::register($this->view);

        $this->view->registerJs("jQuery('#{$this->buttonId}').privateNote();");

        return Html::button(
            Html::tag('span', '', ['class' => 'fas fa-lock']),
            [
                'class' => 'btn btn-default',
                'id' => $this->buttonId,
                'data' => [
                    'target' => '#' . $this->textId,
                ],
            ],
        );
    }

    protected function renderText(): string
    {
        $this->view->registerCss("#{$this->textId}{display:none}");

        return Html::tag(
            'div',
            TypeHelper::instanceOf($this->formatter, Formatter::class)->asNtext($this->text),
            ['id' => $this->textId],
        );
    }

    public function getButtonId(): string
    {
        return $this->id . '-button';
    }

    public function getTextId(): string
    {
        return $this->id . '-text';
    }
}
