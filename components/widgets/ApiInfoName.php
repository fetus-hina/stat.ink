<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use yii\base\Widget;
use yii\helpers\Html;

final class ApiInfoName extends Widget
{
    public ?string $enName = null;
    public ?string $name = null;
    public ?string $lang = null;

    #[Override]
    public function run(): ?string
    {
        $enName = $this->enName;
        $name = $this->name;
        $lang = $this->lang;
        if ($enName === null || $name === null || $lang === null) {
            return null;
        }

        return Html::tag(
            $lang === 'en-US' || $name !== $enName ? null : 'span',
            Html::encode($name),
            ['class' => 'text-muted'],
        );
    }
}
