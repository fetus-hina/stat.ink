<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\Gender;
use app\models\SalmonTitle2;

/**
 * Implements what gii does not generate for SalmonTitle2
 */
#[InjectTo([SalmonTitle2::class])]
trait SalmonTitle2Trait
{
    public function getTranslatedName(?Gender $gender = null): string
    {
        $text = $this->name;
        if ($gender !== null) {
            if ($gender->id === 1) {
                $text = "{boy}{$text}";
            } else {
                $text = "{girl}{$text}";
            }
        }

        return Yii::t('app-salmon-title2', $text, [
            'boy' => '',
            'girl' => '',
        ]);
    }
}
