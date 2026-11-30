<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\CacheGetOrSet;

use yii\caching\Cache;
use yii\caching\CacheInterface;
use yii\caching\FileCache;

use function PHPStan\Testing\assertType;

function run(Cache $cache, CacheInterface $interface, FileCache $file, int $i, ?string $s): void
{
    // getOrSet() returns what the callable returns
    assertType('int', $cache->getOrSet('key', fn (): int => $i));
    assertType('string|null', $interface->getOrSet(['key', 'n' => 1], fn (): ?string => $s, 3600));
    assertType('array{a: int}', $file->getOrSet('key', function () use ($i): array {
        return ['a' => $i];
    }));

    // The callable receives the cache
    $file->getOrSet('key', function ($c): int {
        assertType('yii\caching\FileCache', $c);
        return 1;
    });
}
