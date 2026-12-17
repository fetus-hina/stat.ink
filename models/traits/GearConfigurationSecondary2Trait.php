<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\models\GearConfigurationSecondary2;
use yii\db\ActiveQuery;

use const SORT_ASC;

/**
 * Implements what gii does not generate for GearConfigurationSecondary2
 */
#[InjectTo([GearConfigurationSecondary2::class])]
trait GearConfigurationSecondary2Trait
{
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()->orderBy(['gear_configuration_secondary2.config_id' => SORT_ASC]);
    }
}
