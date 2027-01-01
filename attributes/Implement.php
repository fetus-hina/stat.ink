<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\attributes;

use Attribute;

/**
 * Makes the gii model generator declare the interfaces, which the trait implements, on the models that use the trait
 *
 * @see InjectTo
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Implement
{
    /**
     * @param list<class-string> $interfaces
     */
    public function __construct(public array $interfaces)
    {
    }
}
