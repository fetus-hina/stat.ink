<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\attributes;

use Attribute;
use yii\db\ActiveQuery;

/**
 * Makes the gii model generator write find() of the models that use the trait, to return the query class
 *
 * The query class is written by hand; the generator does not generate it. A model has at most one query class,
 * and the traits of a model with one do not declare find(), which the find() of the model would hide.
 *
 * @see InjectTo
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class CustomQuery
{
    /**
     * @param class-string<ActiveQuery> $class The query class
     */
    public function __construct(public string $class)
    {
    }
}
