<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\attributes;

use Attribute;

/**
 * Makes the gii model generator use the trait in the models it names
 *
 * The generator looks for the traits in models/traits (app\models\traits).
 *
 * @see Implement
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class InjectTo
{
    /**
     * @param list<class-string> $targetClasses
     */
    public function __construct(public array $targetClasses)
    {
    }
}
