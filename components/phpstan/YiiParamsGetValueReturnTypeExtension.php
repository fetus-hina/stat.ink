<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\phpstan;

use Override;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\VarLikeIdentifier;
use yii\helpers\BaseArrayHelper;

/**
 * Keeps ArrayHelper::getValue(Yii::$app->params, ...) typed as mixed
 *
 * mspirkov/yii2-phpstan types the params by running the config files, some of which are
 * generated per environment and are not in the repository (e.g. config/cloudflare/turnstile.php).
 * The runtime checks of the values would then be reported as always true or always false,
 * depending on where PHPStan runs.
 *
 * PHPStan unions the types of the extensions for the same call, so mixed wins over the type
 * that mspirkov/yii2-phpstan infers.
 *
 * Only Yii::$app->params passed directly is covered. The params read in other ways, such as
 * getValue(Yii::$app, 'params.foo') or through a variable, are still typed by the config.
 */
final class YiiParamsGetValueReturnTypeExtension implements DynamicStaticMethodReturnTypeExtension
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
        if (!isset($args[0])) {
            return null;
        }

        return self::isYiiParams($args[0]->value) ? new MixedType() : null;
    }

    /**
     * Whether the expression is Yii::$app->params as written
     */
    public static function isYiiParams(Expr $expr): bool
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
}
