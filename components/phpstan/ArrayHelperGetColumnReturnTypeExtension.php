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
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\Accessory\NonEmptyArrayType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use yii\helpers\BaseArrayHelper;

use function count;

/**
 * Infers the return type of ArrayHelper::getColumn() from the types of the array and the name
 *
 * getColumn() calls getValue($element, $name) for each element, so the value type is the type
 * of such a call for an element of the array, which the getValue() extension of
 * mspirkov/yii2-phpstan infers. The keys are kept unless $keepKeys is false.
 *
 * When the first argument is not an array, $keepKeys is not a constant, or the value type
 * cannot be inferred, is never (a closure that never returns) or contains mixed, the declared
 * return type (array) is kept.
 *
 * The declared type is kept for Yii::$app->params too, whose type depends on the config files of
 * the environment. Only Yii::$app->params passed directly is covered, as in
 * YiiParamsGetValueReturnTypeExtension; its elements or a variable holding it are still typed by
 * the config.
 */
final class ArrayHelperGetColumnReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
{
    #[Override]
    public function getClass(): string
    {
        return BaseArrayHelper::class;
    }

    #[Override]
    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        // A subclass that overrides getColumn() may read the elements in another way
        return $methodReflection->getName() === 'getColumn' &&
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

        $keepKeys = isset($args[2]) ? self::constantBool($scope->getType($args[2]->value)) : true;
        if ($keepKeys === null) {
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

        $types = $keepKeys
            ? [new ArrayType($array->getIterableKeyType(), $value)]
            : [new ArrayType(new IntegerType(), $value), new AccessoryArrayListType()];

        // Keeping the keys of a list makes a list
        if ($keepKeys && $array->isList()->yes()) {
            $types[] = new AccessoryArrayListType();
        }

        if ($array->isIterableAtLeastOnce()->yes()) {
            $types[] = new NonEmptyArrayType();
        }

        return TypeCombinator::intersect(...$types);
    }

    /**
     * Whether the type contains mixed anywhere, explicit or implicit
     *
     * Such a type would be stricter than the declared return type (array), whose elements are
     * implicitly mixed, without telling more about the values.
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

    private static function constantBool(Type $type): ?bool
    {
        return match (true) {
            $type->isTrue()->yes() => true,
            $type->isFalse()->yes() => false,
            default => null,
        };
    }
}
