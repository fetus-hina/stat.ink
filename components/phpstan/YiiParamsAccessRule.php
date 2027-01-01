<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\phpstan;

use Override;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PhpParser\Node;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use app\components\helpers\AppParams;
use yii\base\Application;

/**
 * Reports ->params of the application (e.g. Yii::$app->params) outside AppParams
 *
 * mspirkov/yii2-phpstan types the params by running the config files, some of which are generated
 * per environment and are not in the repository (e.g. config/cloudflare/turnstile.php). A direct
 * read would then be typed differently depending on where PHPStan runs, while AppParams reads them
 * as an untyped array and checks each value.
 *
 * The rule catches a direct read written by mistake, not every way around it. It does not cover:
 *
 * - a receiver typed only as yii\base\Module (e.g. $this->module->params in a controller), since
 *   the params of the other modules are not the application params
 * - a dynamic property name (e.g. $app->{'params'}) or a path through ArrayHelper::getValue()
 *   (e.g. getValue(Yii::$app, 'params.foo'))
 *
 * @implements Rule<PropertyFetch>
 */
final class YiiParamsAccessRule implements Rule
{
    /**
     * @param class-string $allowedClass The class that reads the params for the others
     */
    public function __construct(
        private readonly string $allowedClass = AppParams::class,
    ) {
    }

    #[Override]
    public function getNodeType(): string
    {
        return PropertyFetch::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || $node->name->toString() !== 'params') {
            return [];
        }

        if ($scope->getClassReflection()?->getName() === $this->allowedClass) {
            return [];
        }

        if (!new ObjectType(Application::class)->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'Read the application params through ' . $this->allowedClass . ', not ->params of the application.',
            )
                ->identifier('statink.yiiParams')
                ->build(),
        ];
    }
}
