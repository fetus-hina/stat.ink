<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\Translator;
use app\models\DeathReason;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for DeathReason
 *
 * @property-read string $translatedName
 */
#[InjectTo([DeathReason::class])]
trait DeathReasonTrait
{
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()->with('type');
    }

    /**
     * @return array<string, string>
     */
    public function getTranslatedNameList(): array
    {
        return match ($this->type?->key) {
            'main' => Translator::translateToAll('app-weapon', $this->name),
            'sub' => Translator::translateToAll('app-subweapon', $this->name),
            'special' => Translator::translateToAll('app-special', $this->name),
            default => Translator::translateToAll('app-death', $this->name),
        };
    }

    public function getTranslatedName(): string
    {
        return match ($this->type?->key) {
            'main' => Yii::t('app-weapon', $this->name),
            'sub' => Yii::t('app-subweapon', $this->name),
            'special' => Yii::t('app-special', $this->name),
            default => Yii::t('app-death', $this->name),
        };
    }
}
