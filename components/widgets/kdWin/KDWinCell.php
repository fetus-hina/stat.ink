<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\kdWin;

use Override;
use Yii;
use app\assets\EntireKDWinAsset;
use yii\base\Widget;
use yii\bootstrap\BootstrapAsset;
use yii\helpers\Html;
use yii\i18n\Formatter;

use function implode;
use function sprintf;

final class KDWinCell extends Widget
{
    public int $battles = 0;
    public int $win = 0;
    public Formatter $formatter;

    #[Override]
    public function init(): void
    {
        parent::init();
        if (!isset($this->formatter)) {
            $this->formatter = Yii::$app->formatter;
        }
    }

    #[Override]
    public function run(): string
    {
        BootstrapAsset::register($this->view);
        EntireKDWinAsset::register($this->view);

        return Html::tag(
            'td',
            implode('<br>', [
                Html::encode(sprintf(
                    '%s / %s',
                    $this->formatter->asInteger((int)$this->win),
                    $this->formatter->asInteger((int)$this->battles),
                )),
                Html::encode(
                    $this->battles > 0
                        ? $this->formatter->asPercent($this->win / $this->battles, 1)
                        : '-',
                ),
            ]),
            [
                'class' => [
                    'text-center',
                    'kdcell',
                    'percent-cell',
                ],
                'data' => [
                    'battle' => (string)(int)$this->battles,
                    'percent' => $this->battles > 0
                        ? ($this->win * 100 / $this->battles)
                        : '',
                ],
            ],
        );
    }
}
