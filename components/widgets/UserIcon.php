<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use app\models\User;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Url;

use function array_filter;
use function implode;

final class UserIcon extends Widget
{
    public User $user;
    /**
     * @var array<string, mixed>
     */
    public array $options = [];

    #[Override]
    public function run(): string
    {
        return implode('', [
            FallbackableImage::widget([
                'srcs' => array_filter(
                    [
                        $this->user->userIcon->url ?? null,
                        $this->user->jdenticonUrl,
                    ],
                    static fn (?string $src): bool => $src !== null,
                ),
                'options' => $this->options,
            ]),
            Html::tag('meta', '', [
                'itemprop' => 'image',
                'content' => Url::to($this->user->iconUrl, true),
            ]),
        ]);
    }
}
