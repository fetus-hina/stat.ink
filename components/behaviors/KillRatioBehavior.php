<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\components\helpers\KillRatio;
use app\components\helpers\TypeHelper;
use yii\base\Component;
use yii\behaviors\AttributeBehavior;
use yii\db\BaseActiveRecord;
use yii\helpers\ArrayHelper;

use function round;

/**
 * Fills the kill ratio of a battle, rounded to 2 decimal places, from its kills and deaths on insert and update
 *
 * @see KillRatio::fromCounts()
 */
final class KillRatioBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        BaseActiveRecord::EVENT_BEFORE_INSERT => ['kill_ratio'],
        BaseActiveRecord::EVENT_BEFORE_UPDATE => ['kill_ratio'],
    ];

    public string $killAttribute = 'kill';
    public string $deathAttribute = 'death';

    #[Override]
    protected function getValue($event): ?float
    {
        $owner = TypeHelper::instanceOf($this->owner, Component::class);
        $kill = TypeHelper::intOrNull(ArrayHelper::getValue($owner, $this->killAttribute));
        $death = TypeHelper::intOrNull(ArrayHelper::getValue($owner, $this->deathAttribute));
        if ($kill === null || $death === null) {
            return null;
        }

        $ratio = KillRatio::fromCounts($kill, $death);
        return $ratio === null ? null : round($ratio, 2);
    }
}
