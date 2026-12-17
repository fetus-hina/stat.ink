<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\gii;

use Codeception\Test\Unit;
use JsonSerializable;
use Stringable;
use app\attributes\Behavior;
use app\attributes\ExternalLabels;
use app\attributes\ExternalRules;
use app\components\gii\model\InjectedTrait;
use app\tests\unit\gii\data\behaviors\FillsSecretBehavior;
use app\tests\unit\gii\data\query\QuuxQuery;
use app\tests\unit\gii\data\traits\BehaviorsTrait;
use app\tests\unit\gii\data\traits\BrokenRulesTrait;
use app\tests\unit\gii\data\traits\ConstantsTrait;
use app\tests\unit\gii\data\traits\ContradictingBehaviorTrait;
use app\tests\unit\gii\data\traits\CustomQueryTrait;
use app\tests\unit\gii\data\traits\ExtendableTrait;
use app\tests\unit\gii\data\traits\FindAndQueryTrait;
use app\tests\unit\gii\data\traits\IdentityTrait;
use app\tests\unit\gii\data\traits\MoreBehaviorsTrait;
use app\tests\unit\gii\data\traits\MoreRulesTrait;
use app\tests\unit\gii\data\traits\NotABehaviorTrait;
use app\tests\unit\gii\data\traits\NotAQueryTrait;
use app\tests\unit\gii\data\traits\NotATrait;
use app\tests\unit\gii\data\traits\NotInjectedTrait;
use app\tests\unit\gii\data\traits\OtherQueryTrait;
use app\tests\unit\gii\data\traits\OwnMethodRulesTrait;
use app\tests\unit\gii\data\traits\ReplacedRulesTrait;
use app\tests\unit\gii\data\traits\RulesTrait;
use app\tests\unit\gii\data\traits\SecondReplacedRulesTrait;
use app\tests\unit\gii\data\traits\StaticRulesTrait;
use app\tests\unit\gii\data\traits\nested\NestedTrait;
use yii\behaviors\AttributeBehavior;
use yii\behaviors\TimestampBehavior;
use yii\web\IdentityInterface;

use function array_map;

final class InjectedTraitTest extends Unit
{
    public function testFromTraitReadsTheAttributes(): void
    {
        $trait = InjectedTrait::fromTrait(IdentityTrait::class);

        $this->assertNotNull($trait);
        $this->assertSame(IdentityTrait::class, $trait->name);
        $this->assertSame('IdentityTrait', $trait->shortName());
        $this->assertSame(['app\models\Foo', 'app\models\Bar'], $trait->targets);
        $this->assertSame([Stringable::class, IdentityInterface::class], $trait->interfaces);
        $this->assertSame([], $trait->behaviors);
        $this->assertNull($trait->query);
        $this->assertSame([], $trait->rules);
        $this->assertSame([], $trait->labels);
        $this->assertFalse($trait->extendable);
    }

    public function testFromTraitReadsExtendable(): void
    {
        $trait = InjectedTrait::fromTrait(ExtendableTrait::class);

        $this->assertNotNull($trait);
        $this->assertTrue($trait->extendable);
    }

    public function testFromTraitReadsTheExternalRulesAndLabelsInOrder(): void
    {
        $trait = InjectedTrait::fromTrait(RulesTrait::class);

        $this->assertNotNull($trait);
        $this->assertEquals(
            [
                new ExternalRules(ExternalRules::APPEND, 'emailRules'),
                new ExternalRules(ExternalRules::PREPEND, 'trimRules'),
            ],
            $trait->rules,
        );
        $this->assertEquals([new ExternalLabels(ExternalLabels::MERGE, 'translatedLabels')], $trait->labels);
    }

    public function testFromTraitReadsTheCustomQuery(): void
    {
        $trait = InjectedTrait::fromTrait(CustomQueryTrait::class);

        $this->assertNotNull($trait);
        $this->assertSame(QuuxQuery::class, $trait->query);
        $this->assertFalse($trait->declaresFind);
    }

    public function testFromTraitTellsWhetherTheTraitDeclaresFind(): void
    {
        $trait = InjectedTrait::fromTrait(FindAndQueryTrait::class);

        $this->assertNotNull($trait);
        $this->assertTrue($trait->declaresFind);
    }

    public function testFromTraitReadsTheBehaviorsInOrder(): void
    {
        $trait = InjectedTrait::fromTrait(MoreBehaviorsTrait::class);

        $this->assertNotNull($trait);
        $this->assertSame(
            [FillsSecretBehavior::class, AttributeBehavior::class],
            array_map(static fn (Behavior $behavior): string => $behavior->class, $trait->behaviors),
        );
        $this->assertSame(['secret'], $trait->behaviors[0]->fills);
        $this->assertSame([], $trait->behaviors[0]->config);
        $this->assertSame([], $trait->behaviors[1]->fills);
        $this->assertSame(
            ['attributes' => ['beforeInsert' => ['token'], 'beforeValidate' => 'name'], 'value' => 'abc'],
            $trait->behaviors[1]->config,
        );
    }

    public function testFromTraitWithOneBehavior(): void
    {
        $trait = InjectedTrait::fromTrait(BehaviorsTrait::class);

        $this->assertNotNull($trait);
        $this->assertCount(1, $trait->behaviors);
        $this->assertSame(TimestampBehavior::class, $trait->behaviors[0]->class);
        $this->assertSame([], $trait->behaviors[0]->fills);
    }

    public function testFromTraitWithoutImplement(): void
    {
        $trait = InjectedTrait::fromTrait(ConstantsTrait::class);

        $this->assertNotNull($trait);
        $this->assertSame(['app\models\Foo'], $trait->targets);
        $this->assertSame([], $trait->interfaces);
    }

    public function testFromTraitWithoutInjectTo(): void
    {
        $this->assertNull(InjectedTrait::fromTrait(NotInjectedTrait::class));
    }

    public function testFromTraitWithAClass(): void
    {
        $this->assertNull(InjectedTrait::fromTrait(NotATrait::class));
    }

    public function testInjectsInto(): void
    {
        $trait = InjectedTrait::fromTrait(IdentityTrait::class);

        $this->assertNotNull($trait);
        $this->assertTrue($trait->injectsInto('app\models\Foo'));
        $this->assertTrue($trait->injectsInto('app\models\Bar'));
        $this->assertFalse($trait->injectsInto('app\models\Baz'));
        $this->assertFalse($trait->injectsInto('Foo'));
    }

    public function testFindInScansTheDirectoryRecursively(): void
    {
        $traits = InjectedTrait::findIn(__DIR__ . '/data/traits', 'app\tests\unit\gii\data\traits');

        $this->assertSame(
            [
                BehaviorsTrait::class,
                BrokenRulesTrait::class,
                ConstantsTrait::class,
                ContradictingBehaviorTrait::class,
                CustomQueryTrait::class,
                ExtendableTrait::class,
                FindAndQueryTrait::class,
                IdentityTrait::class,
                MoreBehaviorsTrait::class,
                MoreRulesTrait::class,
                NotABehaviorTrait::class,
                NotAQueryTrait::class,
                OtherQueryTrait::class,
                OwnMethodRulesTrait::class,
                ReplacedRulesTrait::class,
                RulesTrait::class,
                SecondReplacedRulesTrait::class,
                StaticRulesTrait::class,
                NestedTrait::class,
            ],
            array_map(static fn (InjectedTrait $trait): string => $trait->name, $traits),
        );
        $this->assertSame([JsonSerializable::class, Stringable::class], $traits[18]->interfaces);
    }

    public function testFindInAMissingDirectory(): void
    {
        $this->assertSame([], InjectedTrait::findIn(__DIR__ . '/data/missing', 'app\tests\unit\gii\data\missing'));
    }
}
