<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\Gear2;

/**
 * Implements what gii does not generate for Gear2
 */
#[InjectTo([Gear2::class])]
trait Gear2Trait
{
    private ?string $translatedName = null;

    public function getTranslatedName(): string
    {
        if ($this->translatedName === null) {
            $this->translatedName = Yii::t('app-gear2', $this->name);
        }
        return $this->translatedName;
    }
}
