<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\TimezoneGroup;
use yii\db\ActiveQuery;

use const SORT_ASC;

/**
 * Implements what gii does not generate for TimezoneGroup
 */
#[InjectTo([TimezoneGroup::class])]
trait TimezoneGroupTrait
{
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()
            ->with('timezones')
            ->orderBy([
                'order' => SORT_ASC,
            ]);
    }
}
