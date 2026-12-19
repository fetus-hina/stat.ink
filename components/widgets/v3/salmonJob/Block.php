<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3\salmonJob;

use Override;
use Yii;
use app\assets\FlexboxAsset;
use app\components\helpers\TypeHelper;
use yii\base\Widget;
use yii\helpers\Html;
use yii\web\View;

use function implode;
use function trim;

final class Block extends Widget
{
    public int|float|string $value;

    public ?string $label = null;

    /**
     * @var string|array<mixed>
     */
    public string|array $format = 'text';

    #[Override]
    public function run(): string
    {
        $view = $this->view;
        if ($view instanceof View) {
            FlexboxAsset::register($this->view);
        }

        return Html::tag(
            'div',
            implode('', [
                $this->renderLabel(),
                $this->renderValue(),
            ]),
            [
                'class' => [
                    'd-flex',
                    'flex-column-reverse',
                    'justify-content-end',
                ],
            ],
        );
    }

    private function renderLabel(): string
    {
        $label = trim((string)$this->label);
        if ($label === '') {
            return '';
        }

        return Html::tag('small', Html::encode($label), [
            'class' => [
                'd-none',
                'd-sm-block',
                'px-1',
                'text-center',
                'text-muted',
            ],
        ]);
    }

    private function renderValue(): string
    {
        $value = TypeHelper::stringOrEmpty(Yii::$app->formatter->format($this->value, $this->format));
        return Html::tag('div', $value, [
            'class' => [
                'pl-1',
                'pr-1',
                'text-center',
            ],
        ]);
    }
}
