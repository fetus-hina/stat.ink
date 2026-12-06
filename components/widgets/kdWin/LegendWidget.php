<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\kdWin;

use Override;
use Yii;
use yii\base\Widget;
use yii\helpers\Html;

use function implode;

final class LegendWidget extends Widget
{
    public string $id = 'kdwin-legend';

    #[Override]
    public function run(): string
    {
        return implode('', [
            Html::tag(
                'h3',
                Html::encode(Yii::t('app', 'Legend')),
                ['id' => $this->id . '-legend'],
            ),
            Html::tag('div', implode('', [
                LegendPercentageWidget::widget(['id' => $this->id . '-pct']),
                LegendPopulationWidget::widget(['id' => $this->id . '-pop']),
            ]), ['id' => $this->id]),
        ]);
    }
}
