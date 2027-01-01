<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\attributes;

use Attribute;

/**
 * Makes the gii model generator take the rules of the models that use the trait from a method of the trait
 *
 * The method is an instance method of the trait that returns a list of rules, so the rules can hold closures and
 * refer to $this. The generated rules() returns the rules of the PREPEND methods, the generated rules and the rules
 * of the APPEND methods, in this order; Yii runs the rules in their order, so a filter such as trim is prepended to
 * run before the validators. The rules() of a REPLACE method returns only its rules, for a model whose generated
 * rules do not fit. A model has at most one REPLACE method, and none with PREPEND or APPEND.
 *
 * The methods of a mode come in the order of the traits and of the attributes.
 *
 * The method is not one that the model declares itself, which would hide it: a method of the base class, such as
 * rules(), or a getter, which may be a relation.
 *
 * @see InjectTo
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class ExternalRules
{
    public const string PREPEND = 'prepend';
    public const string APPEND = 'append';
    public const string REPLACE = 'replace';

    /**
     * @param self::PREPEND|self::APPEND|self::REPLACE $mode How the rules of the method are used
     * @param string $method The name of the method of the trait that returns the rules
     */
    public function __construct(public string $mode, public string $method)
    {
    }
}
