<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\InjectTo;
use app\models\Timezone;
use app\models\TimezoneGroup;
use yii\db\ActiveQuery;

use const SORT_ASC;

/**
 * Implements what gii does not generate for TimezoneGroup
 *
 * @property-read Timezone[] $sortedTimezones
 */
#[InjectTo([TimezoneGroup::class])]
trait TimezoneGroupTrait
{
    /**
     * The timezones of the group in their order
     *
     * @return ActiveQuery<Timezone>
     */
    public function getSortedTimezones(): ActiveQuery
    {
        return $this->getTimezones()
            ->orderBy(['{{timezone}}.[[order]]' => SORT_ASC]);
    }
}
