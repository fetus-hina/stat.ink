<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use DateTimeImmutable;
use Override;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\Battle2;
use app\models\SplatoonVersion2;
use yii\behaviors\AttributeBehavior;
use yii\db\BaseActiveRecord;

use function is_string;

/**
 * Fills the version of the game of a battle of Splatoon 2 on insert, from the time of the battle, unless it is given
 *
 * @extends AttributeBehavior<Battle2>
 */
final class Battle2VersionBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        BaseActiveRecord::EVENT_BEFORE_INSERT => ['version_id'],
    ];

    /**
     * Returns the time of a battle: the first of the values that is a time string
     *
     * The values are read as mixed: they may be a Now expression before insert.
     */
    public static function timeOf(mixed ...$values): ?DateTimeImmutable
    {
        foreach ($values as $value) {
            $time = is_string($value) ? DateTimeHelper::parse($value) : null;
            if ($time !== null) {
                return $time;
            }
        }

        return null;
    }

    #[Override]
    protected function getValue($event): ?int
    {
        $battle = TypeHelper::instanceOf($this->owner, Battle2::class);
        if ($battle->version_id !== null) {
            return TypeHelper::int($battle->version_id);
        }

        $time = self::timeOf($battle->getAttribute('end_at'), $battle->getAttribute('created_at'));
        return SplatoonVersion2::findCurrentVersion($time)?->id;
    }
}
