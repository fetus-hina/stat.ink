<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\DeathReason2;

/**
 * Implements what gii does not generate for DeathReason2
 */
#[InjectTo([DeathReason2::class])]
trait DeathReason2Trait
{
    /**
     * @return array<string, string>
     */
    public function getTranslatedNameList(): array
    {
        return match ($this->type?->key) {
            'main' => Translator::translateToAll('app-weapon2', $this->name),
            'sub' => Translator::translateToAll('app-subweapon2', $this->name),
            'special' => Translator::translateToAll('app-special2', $this->name),
            default => Translator::translateToAll('app-death2', $this->name),
        };
    }

    public function getTranslatedName(?string $language = null): string
    {
        return match ($this->type?->key) {
            'main' => Yii::t('app-weapon2', $this->name, [], $language),
            'sub' => Yii::t('app-subweapon2', $this->name, [], $language),
            'special' => Yii::t('app-special2', $this->name, [], $language),
            default => Yii::t('app-death2', $this->name, [], $language),
        };
    }
}
