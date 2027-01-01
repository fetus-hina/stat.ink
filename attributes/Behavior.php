<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\attributes;

use Attribute;

/**
 * Makes the gii model generator attach a behavior to the models that use the trait
 *
 * The generator writes the behaviors() of a model from the #[Behavior] of all its traits, in the order of the traits
 * and of the attributes. The columns that a behavior fills after the validation, such as on insert or update, are
 * not required by the rules, as they are still empty when the validation checks them.
 *
 * The generator reads the columns of an AttributeBehavior (TimestampBehavior, BlameableBehavior, ...) from the
 * behavior created with the configuration, and fails if the table does not have one of them. The columns of another
 * behavior are given by fills, and only those that it fills after the validation.
 *
 * The generator writes the configuration into the model as code, so it can only hold arrays, scalars and null. A
 * behavior that needs a closure or an object takes it from its own class.
 *
 * @see InjectTo
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Behavior
{
    /**
     * @param class-string<\yii\base\Behavior> $class The class of the behavior
     * @param list<string> $fills The columns that the behavior fills after the validation, for a behavior other than an
     *   AttributeBehavior
     * @param array<string, mixed> $config The configuration of the behavior, other than its class
     */
    public function __construct(
        public string $class,
        public array $fills = [],
        public array $config = [],
    ) {
    }
}
