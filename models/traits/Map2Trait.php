<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Closure;
use Override;
use Yii;
use app\attributes\InjectTo;
use app\models\Map2;
use app\models\query\Map2Query;
use yii\helpers\ArrayHelper;

use function count;
use function sprintf;
use function str_starts_with;
use function strcmp;
use function strnatcasecmp;
use function substr;

/**
 * Implements what gii does not generate for Map2
 */
#[InjectTo([Map2::class])]
trait Map2Trait
{
    #[Override]
    public static function find(): Map2Query
    {
        return new Map2Query(static::class);
    }

    /**
     * @param (Closure(Map2Query): void)|null $callback
     * @return array<string, string>
     */
    public static function getSortedMap(?Closure $callback = null): array
    {
        Yii::beginProfile(__METHOD__, self::class);
        try {
            $query = self::find();
            if ($callback !== null) {
                $callback($query);
            }

            return Yii::$app->cache->getOrSet(
                [
                    // The key of the method of the model; __METHOD__ gives the name of the trait
                    self::class . '::getSortedMap',
                    Yii::$app->language,
                    $query->createCommand()->rawSql,
                ],
                static fn (): array => ArrayHelper::map(
                    self::sort($query->all()),
                    'key',
                    static fn (self $row): string => Yii::t('app-map2', $row->name),
                ),
                86400,
            );
        } finally {
            Yii::endProfile(__METHOD__, self::class);
        }
    }

    /**
     * @param self[] $list
     * @return self[]
     */
    public static function sort(array $list): array
    {
        $profile = sprintf('Sort %d elements', count($list));
        Yii::beginProfile($profile, __METHOD__);
        try {
            return ArrayHelper::sort(
                $list,
                static fn (self $a, self $b): int => self::compare($a, $b),
            );
        } finally {
            Yii::endProfile($profile, __METHOD__);
        }
    }

    public static function compare(self $a, self $b): int
    {
        return self::getCompareClass($a) <=> self::getCompareClass($b)
            ?: strnatcasecmp(Yii::t('app-map2', $a->name), Yii::t('app-map2', $b->name))
            ?: strnatcasecmp($a->name, $b->name)
            ?: strcmp($a->key, $b->key);
    }

    private static function getCompareClass(self $self): int
    {
        if (str_starts_with($self->key, 'mystery')) {
            if ($self->key === 'mystery') {
                return 1;
            }

            return 1 + (int)substr($self->key, 8);
        }

        return 0;
    }
}
