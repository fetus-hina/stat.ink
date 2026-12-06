<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets\embedVideo;

use Override;
use yii\base\Widget;
use yii\helpers\Html;

use function http_build_query;
use function rawurlencode;
use function round;
use function sprintf;

final class Nicovideo extends Widget
{
    #[Override]
    public static $autoIdPrefix = 'w-nico-';

    public ?string $videoId = null;

    public int|float $width = 847;
    public int|float|null $height = null;

    #[Override]
    public function run(): string
    {
        if ($this->height === null) {
            $this->height = round($this->width / 1.5);
        }

        return Html::tag(
            'div',
            Html::jsFile(
                sprintf(
                    'https://embed.nicovideo.jp/watch/%s/script?%s',
                    rawurlencode($this->videoId ?? ''),
                    http_build_query(
                        [
                            'w' => (string)(int)$this->width,
                            'h' => (string)(int)$this->height,
                        ],
                        '',
                        '&',
                    ),
                ),
            ),
            ['id' => $this->id],
        );
    }
}
