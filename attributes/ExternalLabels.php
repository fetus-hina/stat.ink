<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\attributes;

use Attribute;

/**
 * Makes the gii model generator take the attribute labels of the models that use the trait from a method of the trait
 *
 * The method is an instance method of the trait that returns the labels by attribute names, such as the labels
 * translated by Yii::t(). The generated attributeLabels() returns the generated labels, overwritten by those of the
 * MERGE methods. The attributeLabels() of a REPLACE method returns only its labels. A model has at most one REPLACE
 * method, and none with MERGE.
 *
 * The MERGE methods come in the order of the traits and of the attributes; a later one overwrites an earlier one.
 *
 * The method is not one that the model declares itself, which would hide it: a method of the base class, such as
 * rules(), or a getter, which may be a relation.
 *
 * @see InjectTo
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class ExternalLabels
{
    public const string MERGE = 'merge';
    public const string REPLACE = 'replace';

    /**
     * @param self::MERGE|self::REPLACE $mode How the labels of the method are used
     * @param string $method The name of the method of the trait that returns the labels
     */
    public function __construct(public string $mode, public string $method)
    {
    }
}
