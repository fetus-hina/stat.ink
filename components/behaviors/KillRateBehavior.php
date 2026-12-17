<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\components\helpers\TypeHelper;
use yii\base\Component;
use yii\behaviors\AttributeBehavior;
use yii\db\BaseActiveRecord;
use yii\helpers\ArrayHelper;

/**
 * Fills the kill rate of a battle, the percentage of kills in kills and deaths, on insert and update
 *
 * It is null without kills nor deaths.
 */
final class KillRateBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        BaseActiveRecord::EVENT_BEFORE_INSERT => ['kill_rate'],
        BaseActiveRecord::EVENT_BEFORE_UPDATE => ['kill_rate'],
    ];

    public string $killAttribute = 'kill';
    public string $deathAttribute = 'death';

    #[Override]
    protected function getValue($event): int|float|null
    {
        $owner = TypeHelper::instanceOf($this->owner, Component::class);
        $kill = TypeHelper::intOrNull(ArrayHelper::getValue($owner, $this->killAttribute));
        $death = TypeHelper::intOrNull(ArrayHelper::getValue($owner, $this->deathAttribute));
        if ($kill === null || $death === null || $kill + $death === 0) {
            return null;
        }

        return $kill * 100 / ($kill + $death);
    }
}
