<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\phpstan;

use ArrayAccess;
use Closure;
use Override;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\VarLikeIdentifier;
use yii\base\Model;
use yii\helpers\BaseArrayHelper;

use function array_map;
use function array_pop;
use function count;
use function is_int;
use function is_string;
use function strrpos;
use function substr;

/**
 * Infers the return type of ArrayHelper::getValue() from the types of the array and the key
 *
 * It follows the lookup order of BaseArrayHelper::getValue(): a closure key, a key path given as
 * an array, a literal key (even one that contains a dot), and then a dotted key path.
 *
 * Non-constant keys are assumed to name a single element, not a dotted key path.
 * When the type cannot be inferred, the declared return type (mixed) is kept.
 *
 * Yii::$app->params is left alone: PHPStan types it by the config files of the analysing
 * environment, and some of them are local files that may be absent. Only the expression
 * Yii::$app->params itself is recognized, so pass it directly rather than through a variable.
 */
final class ArrayHelperGetValueReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
{
    #[Override]
    public function getClass(): string
    {
        return BaseArrayHelper::class;
    }

    #[Override]
    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'getValue';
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

        if (self::isYiiParams($args[0]->value)) {
            return null;
        }

        $target = $scope->getType($args[0]->value);
        $key = $scope->getType($args[1]->value);
        $default = isset($args[2]) ? $scope->getType($args[2]->value) : new NullType();

        if (new ObjectType(Closure::class)->isSuperTypeOf($key)->yes()) {
            return TypeCombinator::union(
                ...array_map(
                    fn ($acceptor): Type => $acceptor->getReturnType(),
                    $key->getCallableParametersAcceptors($scope),
                ),
            );
        }

        if ($key->isArray()->yes()) {
            return $this->resolveKeyPath($target, $key, $default, $scope);
        }

        return $this->resolveKey($target, $key, $default, $scope);
    }

    private function resolveKeyPath(Type $target, Type $key, Type $default, Scope $scope): ?Type
    {
        $arrays = $key->getConstantArrays();
        if (count($arrays) !== 1 || !$arrays[0]->isList()->yes()) {
            return null;
        }

        $parts = $arrays[0]->getValueTypes();
        $lastPart = array_pop($parts);
        if ($lastPart === null) {
            return null;
        }

        // The intermediate lookups do not pass the default value
        $current = $target;
        foreach ($parts as $part) {
            $current = $this->resolveKey($current, $part, new NullType(), $scope);
            if ($current === null) {
                return null;
            }
        }

        return $this->resolveKey($current, $lastPart, $default, $scope);
    }

    private function resolveKey(Type $target, Type $key, Type $default, Scope $scope): ?Type
    {
        $values = $key->getConstantScalarValues();
        if ($values !== []) {
            $results = [];
            foreach ($values as $value) {
                if (!is_int($value) && !is_string($value)) {
                    return null;
                }

                $result = $this->resolveConstantKey($target, $value, $default, $scope);
                if ($result === null) {
                    return null;
                }

                $results[] = $result;
            }

            return TypeCombinator::union(...$results);
        }

        if ($key->isString()->yes() || $key->isInteger()->yes()) {
            return $this->resolveNonConstantKey($target, $default);
        }

        return null;
    }

    private function resolveConstantKey(Type $target, int|string $key, Type $default, Scope $scope): ?Type
    {
        $results = [];
        foreach (TypeUtils::flattenTypes($target) as $member) {
            $result = $this->resolveConstantKeyOnMember($member, $key, $default, $scope);
            if ($result === null) {
                return null;
            }

            $results[] = $result;
        }

        return TypeCombinator::union(...$results);
    }

    private function resolveConstantKeyOnMember(Type $member, int|string $key, Type $default, Scope $scope): ?Type
    {
        if ($member->isNull()->yes() || $member->isScalar()->yes()) {
            // A dotted key path continues on the default value
            return $this->resolveDottedKey($member, $key, $default, $scope);
        }

        if ($member->isArray()->yes()) {
            $offset = self::offsetType($key);
            $has = $member->hasOffsetValueType($offset);
            if ($has->yes()) {
                return $member->getOffsetValueType($offset);
            }

            $fallback = $this->resolveDottedKey($member, $key, $default, $scope);
            if ($fallback === null || $has->no()) {
                return $fallback;
            }

            return TypeCombinator::union($member->getOffsetValueType($offset), $fallback);
        }

        if ($member->isObject()->yes()) {
            if (!self::isPropertyLookup($member)) {
                return null;
            }

            $name = (string)$key;
            if ($member->hasInstanceProperty($name)->yes()) {
                // getValue() reads the property from outside the class
                $property = $member->getInstanceProperty($name, $scope);
                return $property->isPublic() ? $property->getReadableType() : null;
            }

            return strrpos($name, '.') !== false
                ? $this->resolveDottedKey($member, $name, $default, $scope)
                : null;
        }

        return null;
    }

    private function resolveDottedKey(Type $member, int|string $key, Type $default, Scope $scope): ?Type
    {
        if (!is_string($key)) {
            return $default;
        }

        $pos = strrpos($key, '.');
        if ($pos === false) {
            return $default;
        }

        // getValue() passes the default value to the lookup of the prefix
        $intermediate = $this->resolveConstantKey($member, substr($key, 0, $pos), $default, $scope);
        if ($intermediate === null) {
            return null;
        }

        return $this->resolveConstantKey($intermediate, substr($key, $pos + 1), $default, $scope);
    }

    private function resolveNonConstantKey(Type $target, Type $default): ?Type
    {
        $results = [];
        foreach (TypeUtils::flattenTypes($target) as $member) {
            if ($member->isNull()->yes() || $member->isScalar()->yes()) {
                $results[] = $default;
            } elseif ($member->isArray()->yes()) {
                $results[] = $member->getIterableValueType();
                $results[] = $default;
            } else {
                return null;
            }
        }

        return TypeCombinator::union(...$results);
    }

    /**
     * Whether getValue() resolves the keys of the object as its properties
     *
     * getValue() looks up the elements of ArrayAccess objects. Those of models are their
     * properties, but others are not. A subclass of a class that does not implement
     * ArrayAccess is assumed not to implement it either.
     */
    private static function isPropertyLookup(Type $member): bool
    {
        if (new ObjectType(Model::class)->isSuperTypeOf($member)->yes()) {
            return true;
        }

        $classes = $member->getObjectClassReflections();
        if ($classes === []) {
            return false;
        }

        foreach ($classes as $class) {
            if ($class->is(ArrayAccess::class)) {
                return false;
            }
        }

        return true;
    }

    private static function isYiiParams(Expr $expr): bool
    {
        return $expr instanceof PropertyFetch &&
            $expr->name instanceof Identifier &&
            $expr->name->toString() === 'params' &&
            $expr->var instanceof StaticPropertyFetch &&
            $expr->var->class instanceof Name &&
            $expr->var->class->toString() === 'Yii' &&
            $expr->var->name instanceof VarLikeIdentifier &&
            $expr->var->name->toString() === 'app';
    }

    private static function offsetType(int|string $key): Type
    {
        // PHP casts decimal integer strings used as array keys to integers
        if (is_string($key) && (string)(int)$key === $key) {
            return new ConstantIntegerType((int)$key);
        }

        return is_int($key)
            ? new ConstantIntegerType($key)
            : new ConstantStringType($key);
    }
}
