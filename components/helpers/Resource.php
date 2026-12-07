<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Closure;
use LogicException;

/**
 * Holds a value and frees it with a callback when this object is destroyed (RAII)
 *
 * The object cannot be copied (cloned or serialized), so that the value is freed exactly once.
 *
 * @template-covariant T
 */
final class Resource
{
    private readonly Closure $free;

    /**
     * @param T $resource
     * @param callable(T): mixed $freeFunc
     */
    public function __construct(
        private readonly mixed $resource,
        callable $freeFunc,
    ) {
        // static: capturing $this would make a reference cycle and delay the release until GC
        $this->free = static fn (): mixed => $freeFunc($resource);
    }

    public function __destruct()
    {
        if (!TypeHelper::isBlank($this->resource)) {
            ($this->free)();
        }
    }

    private function __clone()
    {
    }

    public function __serialize(): never
    {
        throw new LogicException('A resource cannot be serialized');
    }

    /**
     * @param array<mixed> $data
     */
    public function __unserialize(array $data): never
    {
        throw new LogicException('A resource cannot be unserialized');
    }

    /**
     * @return T
     */
    public function get(): mixed
    {
        return $this->resource;
    }
}
