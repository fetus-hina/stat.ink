<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\phpstan;

use Override;
use PHPStan\Analyser\Scope;
use PHPStan\Node\Expr\TypeExpr;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\Accessory\NonEmptyArrayType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
use PHPStan\Type\NullType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\UnionType;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use yii\helpers\BaseArrayHelper;

use function count;

/**
 * Infers the return type of ArrayHelper::index() from the types of the array and the key
 *
 * Without groups, index() puts each element at the key getValue($element, $key), skipping the
 * elements whose key is null and converting a float key to a string. So the key type is the type
 * of such a call for an element of the array, without null and with float as int|string (a float
 * such as 1.0 becomes "1", which is the int key 1), as an array key; the value type is the type of
 * the elements.
 *
 * When the first argument is not an array, the key is null, groups are given (they nest the
 * result), or the key type cannot be inferred, is never, contains mixed or is not a valid array
 * key (such as an object), the declared return type (array) is kept. As in
 * ArrayHelperGetColumnReturnTypeExtension, the declared type is kept for Yii::$app->params and for
 * the subclasses that override index().
 */
final class ArrayHelperIndexReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
{
    #[Override]
    public function getClass(): string
    {
        return BaseArrayHelper::class;
    }

    #[Override]
    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        // A subclass that overrides index() may index the elements in another way
        return $methodReflection->getName() === 'index' &&
            $methodReflection->getDeclaringClass()->getName() === BaseArrayHelper::class;
    }

    #[Override]
    public function getTypeFromStaticMethodCall(
        MethodReflection $methodReflection,
        StaticCall $methodCall,
        Scope $scope,
    ): ?Type {
        $args = $methodCall->getArgs();
        if (count($args) < 2 || count($args) > 3) {
            return null;
        }

        foreach ($args as $arg) {
            if ($arg->unpack || $arg->name !== null) {
                return null;
            }
        }

        // The params depend on the config files of the environment (see YiiParamsGetValueReturnTypeExtension)
        if (YiiParamsGetValueReturnTypeExtension::isYiiParams($args[0]->value)) {
            return null;
        }

        // Groups nest the result by the values of the groups
        if (isset($args[2])) {
            $groups = $scope->getType($args[2]->value);
            if (!$groups->isConstantArray()->yes() || !$groups->isIterableAtLeastOnce()->no()) {
                return null;
            }
        }

        // Without groups, a null key gives an empty array, which is not worth a type
        if ($scope->getType($args[1]->value)->isNull()->yes()) {
            return null;
        }

        $array = $scope->getType($args[0]->value);
        if (!$array->isArray()->yes()) {
            return null;
        }

        $value = $scope->getType(new StaticCall(
            $methodCall->class,
            new Identifier('getValue'),
            [new Arg(new TypeExpr($array->getIterableValueType())), $args[1]],
        ));
        if ($value instanceof NeverType || self::containsMixed($value)) {
            return null;
        }

        $keyType = self::toKeyType($value);
        if ($keyType === null) {
            return null;
        }

        $types = [new ArrayType($keyType, $array->getIterableValueType())];

        // Every element is kept when no key can be null
        if ($array->isIterableAtLeastOnce()->yes() && $value->isNull()->no()) {
            $types[] = new NonEmptyArrayType();
        }

        return TypeCombinator::intersect(...$types);
    }

    /**
     * Returns the array key type for the values of the key, or null if they are not valid keys
     *
     * index() skips null and converts a float to a string, which is an int key for an integral
     * float such as 1.0 ("1") and a string key otherwise (such as "1.5" or "INF"); PHP converts a
     * bool to an int and keeps an int or a string (a numeric string becomes an int).
     */
    private static function toKeyType(Type $value): ?Type
    {
        $value = TypeCombinator::remove($value, new NullType());
        if ($value instanceof NeverType) {
            return null;
        }

        if (!$value->isFloat()->no()) {
            $value = TypeCombinator::union(
                TypeCombinator::remove($value, new FloatType()),
                new IntegerType(),
                new StringType(),
            );
        }

        $keyType = $value->toArrayKey();
        $arrayKey = new UnionType([new IntegerType(), new StringType()]);
        return $arrayKey->isSuperTypeOf($keyType)->yes() && !$keyType instanceof NeverType
            ? $keyType
            : null;
    }

    /**
     * Whether the type contains mixed anywhere, explicit or implicit
     */
    private static function containsMixed(Type $type): bool
    {
        $found = false;
        TypeTraverser::map($type, static function (Type $type, callable $traverse) use (&$found): Type {
            if ($type instanceof MixedType) {
                $found = true;
                return $type;
            }

            return $traverse($type);
        });

        return $found;
    }
}
