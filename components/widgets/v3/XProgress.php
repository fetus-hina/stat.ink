<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3;

use Override;
use app\components\widgets\Icon;
use yii\helpers\Html;

use function str_repeat;

final class XProgress extends ChallengeProgress
{
    #[Override]
    protected function getMaxWin(): int
    {
        return 5;
    }

    #[Override]
    protected function getMaxLose(): int
    {
        return 5;
    }

    #[Override]
    protected function renderWin(int $win, int $max): string
    {
        return Html::tag(
            'div',
            str_repeat(
                Icon::s3ChallengeProgressWin(),
                $win,
            ),
            ['class' => 'series-progress'],
        );
    }

    #[Override]
    protected function renderLose(int $lose, int $max): string
    {
        return Html::tag(
            'div',
            str_repeat(
                Icon::s3ChallengeProgressLose(),
                $lose,
            ),
            ['class' => 'series-progress'],
        );
    }
}
