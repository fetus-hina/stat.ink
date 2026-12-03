<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use yii\base\Widget;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

use function is_string;
use function vsprintf;

final class MaxmindMessage extends Widget
{
    /**
     * @var array<string, mixed>
     */
    public array $options = [
        'tag' => 'div',
        'class' => 'very-small',
    ];

    #[Override]
    public function run(): string
    {
        $opt = $this->options;
        $tag = ArrayHelper::remove($opt, 'tag', 'div');
        $tag = is_string($tag) || $tag === false || $tag === null ? $tag : 'div';

        return Html::tag(
            $tag,
            vsprintf('This product includes GeoLite2 data created by MaxMind, available from %s.', [
                Html::a(
                    'https://www.maxmind.com/',
                    'https://www.maxmind.com/',
                    [
                        'rel' => 'external nofollow',
                        'target' => '_blank',
                    ],
                ),
            ]),
            $opt,
        );
    }
}
