<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\v3;

use Override;
use Yii;
use app\components\widgets\Icon;
use app\models\Battle3;
use app\models\Salmon3;
use app\models\User;
use yii\base\Widget;
use yii\helpers\Html;

use function implode;

final class BattlePrevNext extends Widget
{
    public ?User $user = null;

    public Battle3|Salmon3|null $prevBattle = null;

    public Battle3|Salmon3|null $nextBattle = null;

    #[Override]
    public function run(): string
    {
        if (
            $this->user === null ||
            ($this->prevBattle === null && $this->nextBattle === null)
        ) {
            return '';
        }

        return Html::tag(
            'div',
            implode('', [
                $this->renderPrev(),
                $this->renderNext(),
            ]),
            [
                'class' => 'row',
                'style' => [
                    'margin-bottom' => '15px',
                ],
            ],
        );
    }

    private function renderPrev(): string
    {
        $user = $this->user;
        if ($this->prevBattle === null || $user === null) {
            return '';
        }

        return Html::tag(
            'div',
            Html::a(
                implode(' ', [
                    Icon::prevPage(),
                    $this->generatePrevLabel($this->prevBattle),
                ]),
                $this->generateUrl($this->prevBattle, $user),
                ['class' => 'btn btn-default'],
            ),
            ['class' => 'col-xs-6'],
        );
    }

    private function renderNext(): string
    {
        $user = $this->user;
        if ($this->nextBattle === null || $user === null) {
            return '';
        }

        return Html::tag(
            'div',
            Html::a(
                implode(' ', [
                    $this->generateNextLabel($this->nextBattle),
                    Icon::nextPage(),
                ]),
                $this->generateUrl($this->nextBattle, $user),
                ['class' => 'btn btn-default'],
            ),
            ['class' => 'col-xs-6 pull-right text-right'],
        );
    }

    private function generateNextLabel(Battle3|Salmon3 $model): string
    {
        return match ($model::class) {
            Battle3::class => Html::encode(Yii::t('app-battle', 'Next Battle')),
            Salmon3::class => Html::encode(Yii::t('app-salmon2', 'Next Job')),
        };
    }

    private function generatePrevLabel(Battle3|Salmon3 $model): string
    {
        return match ($model::class) {
            Battle3::class => Html::encode(Yii::t('app-battle', 'Prev. Battle')),
            Salmon3::class => Html::encode(Yii::t('app-salmon2', 'Prev. Job')),
        };
    }

    /**
     * @return array<int|string, string>
     */
    private function generateUrl(Battle3|Salmon3 $model, User $user): array
    {
        return match ($model::class) {
            Battle3::class => ['/show-v3/battle',
                'screen_name' => $user->screen_name,
                'battle' => $model->uuid,
            ],
            Salmon3::class => ['/salmon-v3/view',
                'screen_name' => $user->screen_name,
                'battle' => $model->uuid,
            ],
        };
    }
}
