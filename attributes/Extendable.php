<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\attributes;

use Attribute;

/**
 * Makes the gii model generator declare the models that use the trait without final, so that a class can extend them
 *
 * The generator declares the other models final. Give it to the trait whose methods a subclass overrides, such as a
 * test double of the model.
 *
 * @see InjectTo
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Extendable
{
}
