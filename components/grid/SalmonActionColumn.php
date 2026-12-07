<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\grid;

use InvalidArgumentException;
use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\widgets\EmbedVideo;
use app\components\widgets\Icon;
use app\models\Salmon2;
use app\models\Salmon3;
use app\models\User;
use yii\grid\Column;
use yii\helpers\Html;

use function array_filter;
use function implode;
use function trim;

final class SalmonActionColumn extends Column
{
    public ?User $user = null;

    /**
     * @inheritdoc
     */
    #[Override]
    protected function renderDataCellContent($model, $key, $index): string
    {
        if (!$model instanceof Salmon2 && !$model instanceof Salmon3) {
            throw new InvalidArgumentException('The model is not a Salmon2 or a Salmon3');
        }

        $user = $this->user ?? $model->user;

        return implode(
            ' ',
            array_filter(
                [
                    Html::a(
                        Html::encode(Yii::t('app', 'Detail')),
                        $this->getDetailUrl($model, $user),
                        [
                            'class' => [
                                'btn',
                                'btn-primary',
                                'btn-xs',
                            ],
                        ],
                    ),
                    !TypeHelper::isBlank($model->link_url)
                        ? Html::a(
                            EmbedVideo::isSupported($model->link_url)
                                ? Icon::videoLink()
                                : Icon::link(),
                            $model->link_url,
                            [
                                'class' => [
                                    'btn',
                                    'btn-default',
                                    'btn-xs',
                                ],
                                'rel' => implode(' ', [
                                    'nofollow',
                                    'noopener',
                                    'noreferrer',
                                ]),
                                'target' => '_blank',
                            ],
                        )
                        : null,
                ],
                static fn (?string $content): bool => $content !== null && trim($content) !== '',
            ),
        );
    }

    /**
     * @return array<int|string, int|string>
     */
    private function getDetailUrl(Salmon2|Salmon3 $model, User $user): array
    {
        return match ($model::class) {
            Salmon2::class => ['salmon/view',
                'screen_name' => $user->screen_name,
                'id' => $model->id,
            ],
            Salmon3::class => ['salmon-v3/view',
                'screen_name' => $user->screen_name,
                'battle' => $model->uuid,
            ],
        };
    }
}
