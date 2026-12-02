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
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\Php\PhpPropertyReflection;
use PHPStan\Type\ArrayType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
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
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use yii\base\BaseObject;
use yii\base\Component;
use yii\db\BaseActiveRecord;
use yii\helpers\BaseArrayHelper;

use function count;
use function in_array;
use function str_contains;

/**
 * Infers the return type of ArrayHelper::map() from the types of the array, $from, $to and $group
 *
 * map() puts getValue($element, $to) at the key getValue($element, $from) of each element, under
 * the key getValue($element, $group) when $group is given. The keys are used as array keys as they
 * are, so a null key becomes '', a float key is truncated to an int and a bool key becomes 0 or 1.
 *
 * When $from and $to are strings without a dot and $group is not given, map() calls array_column()
 * instead: it appends the elements without the $from key with the next int key, and skips the
 * elements without the $to key. Whenever array_column() may be used (names that are not constant
 * included), the int key is added to the key type unless every element surely has the key: an
 * offset that always exists, a native public property of a final class that is always initialized,
 * or a magic property that is never null and for which __isset() is true then (an ActiveRecord
 * attribute, or a property backed by a getter of BaseObject or Component), as array_column() reads
 * a magic property only when __isset() is true. The skipped elements only make the result smaller,
 * so the value type stays the same.
 *
 * When the first argument is not an array, $group may be null (the result may be nested or not), a
 * key cannot be inferred, contains mixed or is not a valid array key (such as an object), the
 * declared return type (array) is kept. As in ArrayHelperIndexReturnTypeExtension, the declared
 * type is kept for Yii::$app->params and for the subclasses that override map().
 */
final class ArrayHelperMapReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
{
    #[Override]
    public function getClass(): string
    {
        return BaseArrayHelper::class;
    }

    #[Override]
    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        // A subclass that overrides map() may map the elements in another way
        return $methodReflection->getName() === 'map' &&
            $methodReflection->getDeclaringClass()->getName() === BaseArrayHelper::class;
    }

    #[Override]
    public function getTypeFromStaticMethodCall(
        MethodReflection $methodReflection,
        StaticCall $methodCall,
        Scope $scope,
    ): ?Type {
        $args = $methodCall->getArgs();
        if (count($args) < 3 || count($args) > 4) {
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

        $array = $scope->getType($args[0]->value);
        if (!$array->isArray()->yes()) {
            return null;
        }

        $element = $array->getIterableValueType();

        // A group that may be null may nest the result or not
        $group = null;
        if (isset($args[3])) {
            $isNull = $scope->getType($args[3]->value)->isNull();
            if ($isNull->maybe()) {
                return null;
            }

            $group = $isNull->yes() ? null : $args[3]->value;
        }

        $fromType = $scope->getType($args[1]->value);
        $fromValue = self::getValueType($methodCall, $scope, $element, $args[1]->value);
        $keyType = self::toKeyType($fromValue);
        if ($keyType === null) {
            return null;
        }

        // array_column() appends the elements without the key with the next int key
        $mayUseArrayColumn = $group === null &&
            self::mayBePlainName($fromType) &&
            self::mayBePlainName($scope->getType($args[2]->value));
        if ($mayUseArrayColumn && !self::hasKey($element, $fromType, $fromValue)) {
            $keyType = TypeCombinator::union($keyType, new IntegerType());
        }

        $valueType = self::getValueType($methodCall, $scope, $element, $args[2]->value);
        if ($valueType instanceof NeverType) {
            return null;
        }

        $result = new ArrayType($keyType, $valueType);
        if ($group === null) {
            return $result;
        }

        $groupKeyType = self::toKeyType(self::getValueType($methodCall, $scope, $element, $group));
        return $groupKeyType === null ? null : new ArrayType($groupKeyType, $result);
    }

    /**
     * Returns the type of getValue($element, $key) for an element of the given type
     */
    private static function getValueType(StaticCall $methodCall, Scope $scope, Type $element, Expr $key): Type
    {
        return $scope->getType(new StaticCall(
            $methodCall->class,
            new Identifier('getValue'),
            [new Arg(new TypeExpr($element)), new Arg($key)],
        ));
    }

    /**
     * Whether the type may be a string without a dot, for which map() calls array_column()
     */
    private static function mayBePlainName(Type $type): bool
    {
        if ($type->isString()->no()) {
            return false;
        }

        $strings = $type->getConstantStrings();
        if ($strings === [] || !$type->isConstantScalarValue()->yes()) {
            return true;
        }

        foreach ($strings as $string) {
            if (!str_contains($string->getValue(), '.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether array_column() finds the key in every element
     *
     * An array has it when the offset always exists. An object has it when it is a native public
     * property, or when the value is never null: array_column() checks the other (magic) properties
     * with __isset(), which is false for null in the Yii components and models.
     */
    private static function hasKey(Type $element, Type $from, Type $value): bool
    {
        $strings = $from->getConstantStrings();
        if (count($strings) !== 1 || !$from->isConstantScalarValue()->yes()) {
            return false;
        }

        $name = $strings[0]->getValue();
        if ($element->isArray()->yes()) {
            return $element->hasOffsetValueType(new ConstantStringType($name))->yes();
        }

        if (!$element->isObject()->yes() || !$element->hasInstanceProperty($name)->yes()) {
            return false;
        }

        $classes = $element->getObjectClassReflections();
        if ($classes === []) {
            return false;
        }

        foreach ($classes as $class) {
            if ($class->hasNativeProperty($name)) {
                if (!self::isInitializedPublicProperty($class, $class->getNativeProperty($name))) {
                    return false;
                }
            } elseif (!$value->isNull()->no() || !self::issetIsNotNull($class, $name)) {
                // array_column() reads a magic property only when __isset() is true
                return false;
            }
        }

        return true;
    }

    /**
     * Whether __isset() is true for the magic property whenever its value is not null
     *
     * The value type comes from the PHPDoc (@property), which is trusted as PHPStan does elsewhere:
     * an ActiveRecord attribute typed as non-null is assumed to be loaded and set, though a record
     * selected without the column or not saved yet may have null there.
     *
     * BaseActiveRecord::__isset() is __get() !== null. BaseObject::__isset() and
     * Component::__isset() are getXxx() !== null, which is the value of __get() for a property
     * backed by a getter. Other classes, or the ones that override __get() or __isset(), may answer
     * otherwise.
     */
    private static function issetIsNotNull(ClassReflection $class, string $name): bool
    {
        if (!$class->hasNativeMethod('__get') || !$class->hasNativeMethod('__isset')) {
            return false;
        }

        $get = $class->getNativeMethod('__get')->getDeclaringClass()->getName();
        $isset = $class->getNativeMethod('__isset')->getDeclaringClass()->getName();
        if ($get === BaseActiveRecord::class && $isset === BaseActiveRecord::class) {
            return true;
        }

        $base = [BaseObject::class, Component::class];
        return in_array($get, $base, true) &&
            in_array($isset, $base, true) &&
            $class->hasNativeMethod('get' . $name);
    }

    /**
     * Whether a native property is public, not static and always initialized
     *
     * array_column() skips a typed property while it is uninitialized, so a typed property needs a
     * default value or to be promoted from the constructor; an untyped property is null by default.
     * The class must be final, as a subclass may redeclare the property without a default or skip
     * the constructor.
     */
    private static function isInitializedPublicProperty(
        ClassReflection $class,
        PhpPropertyReflection $property,
    ): bool {
        if (!$class->isFinal() || !$property->isPublic() || $property->isStatic()) {
            return false;
        }

        $native = $property->getNativeReflection();
        return !$native->hasType() || $native->hasDefaultValue() || $native->isPromoted();
    }

    /**
     * Returns the array key type for the values of a key, or null if they are not valid keys
     *
     * PHP uses null as '', truncates a float to an int, converts a bool to an int and keeps an int or a
     * string (a numeric string becomes an int).
     */
    private static function toKeyType(Type $value): ?Type
    {
        if ($value instanceof NeverType || self::containsMixed($value)) {
            return null;
        }

        if (!$value->isNull()->no()) {
            $value = TypeCombinator::union(
                TypeCombinator::remove($value, new NullType()),
                new ConstantStringType(''),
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
