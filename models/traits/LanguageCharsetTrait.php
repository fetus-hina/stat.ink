<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\LanguageCharset;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for LanguageCharset
 */
#[InjectTo([LanguageCharset::class])]
trait LanguageCharsetTrait
{
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()
            ->innerJoinWith('charset')
            ->orderBy('{{charset}}.[[order]] ASC');
    }
}
