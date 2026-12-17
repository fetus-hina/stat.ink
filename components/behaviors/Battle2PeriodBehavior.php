<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\components\helpers\BattleHelper;
use app\components\helpers\TypeHelper;
use app\models\Battle2;
use yii\base\Model;
use yii\behaviors\AttributeBehavior;

/**
 * Fills the period of the schedule of a battle of Splatoon 2 before the validation, from its start time
 *
 * @see Battle2::getVirtualStartTime()
 * @extends AttributeBehavior<Battle2>
 */
final class Battle2PeriodBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        Model::EVENT_BEFORE_VALIDATE => ['period'],
    ];

    #[Override]
    protected function getValue($event): int
    {
        $battle = TypeHelper::instanceOf($this->owner, Battle2::class);
        return BattleHelper::calcPeriod2($battle->getVirtualStartTime()->getTimestamp());
    }
}
