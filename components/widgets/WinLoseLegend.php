<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use yii\base\Widget;
use yii\helpers\Html;

use function hash;
use function implode;
use function sprintf;

final class WinLoseLegend extends Widget
{
    #[Override]
    public function run(): string
    {
        $base = sprintf('legend-%s', hash('crc32b', self::class . '&' . $this->id));
        $mkLegend = static function (string $text, string $color) use ($base): string {
            $span = Html::tag('span', '', ['class' => "{$base}-bg", 'data' => ['color' => $color]]);
            return Html::tag(
                'div',
                $span . ' ' . Html::encode($text),
                ['class' => "{$base}-inner"],
            );
        };
        $html = Html::tag(
            'div',
            $mkLegend(Yii::t('app-results', 'Win'), 'win') . $mkLegend(Yii::t('app-results', 'Lose'), 'lose'),
            ['id' => "{$base}"],
        );

        $this->view->registerCss(implode("\n", [
            sprintf(
                '#%s{%s}',
                $base,
                Html::cssStyleFromArray([
                    'display' => 'inline-block',
                    'border' => '2px solid #ddd',
                    'padding' => '2px 5px',
                ]),
            ),
            sprintf(
                '#%1$s .%1$s-bg{%2$s}',
                $base,
                Html::cssStyleFromArray([
                    'display' => 'inline-block',
                    'width' => '1.618em',
                    'height' => '1em',
                    'line-height' => '1px',
                ]),
            ),
        ]));

        $this->view->registerJs(
            '(function($){' .
                "\$('.{$base}-bg').each(function(){" .
                    "\$(this).css('background-color', window.colorScheme[\$(this).attr('data-color')]);" .
                '})' .
            '})(jQuery);',
        );
        return $html;
    }
}
