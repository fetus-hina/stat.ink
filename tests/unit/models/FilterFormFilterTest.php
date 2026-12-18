<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\models\Battle2FilterForm;
use app\models\Salmon2FilterForm;

final class FilterFormFilterTest extends Unit
{
    public function testBattle2ReadsEveryKindOfCondition(): void
    {
        $form = new Battle2FilterForm();
        $form->filter = ' team:abc12  id:10-20 period:300 with:0123456789abcdef ';

        $this->assertTrue($form->validate(['filter']));
        $this->assertSame('abc12', $form->getFilterTeam());
        $this->assertSame([10, 20], $form->getFilterIdRange());
        $this->assertSame([300, 300], $form->getFilterPeriod());
        $this->assertSame('0123456789abcdef', $form->getFilterWithPrincipalId());
    }

    public function testBattle2ReadsPeriodRange(): void
    {
        $form = new Battle2FilterForm();
        $form->filter = 'period:300-310';

        $this->assertTrue($form->validate(['filter']));
        $this->assertSame([300, 310], $form->getFilterPeriod());
    }

    #[DataProvider('provideInvalidBattle2Filters')]
    public function testBattle2RejectsInvalidCondition(string $filter): void
    {
        $form = new Battle2FilterForm();
        $form->filter = $filter;

        $this->assertFalse($form->validate(['filter']));
        $this->assertTrue($form->hasErrors('filter'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideInvalidBattle2Filters(): array
    {
        return [
            'no colon' => ['team'],
            'no key' => [':abc'],
            'unknown key' => ['rotation:1'],
            'team with a symbol' => ['team:a-b'],
            'single id' => ['id:10'],
            'period not a number' => ['period:abc'],
            'with not 16 hex digits' => ['with:0123'],
            'valid then invalid' => ['team:abc id:x'],
        ];
    }

    /**
     * @param array{int, int} $expected
     */
    #[DataProvider('provideSalmon2Filters')]
    public function testSalmon2ReadsRotation(string $filter, array $expected): void
    {
        $form = new Salmon2FilterForm();
        $form->filter = $filter;

        $this->assertTrue($form->validate(['filter']));
        $this->assertSame($expected, $form->getFilterRotation());
    }

    /**
     * @return array<string, array{string, array{int, int}}>
     */
    public static function provideSalmon2Filters(): array
    {
        return [
            'single' => ['rotation:300', [300, 300]],
            'range' => ['rotation:300-310', [300, 310]],
            'extra spaces' => ['  rotation:300  ', [300, 300]],
        ];
    }

    #[DataProvider('provideInvalidSalmon2Filters')]
    public function testSalmon2RejectsInvalidCondition(string $filter): void
    {
        $form = new Salmon2FilterForm();
        $form->filter = $filter;

        $this->assertFalse($form->validate(['filter']));
        $this->assertTrue($form->hasErrors('filter'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideInvalidSalmon2Filters(): array
    {
        return [
            'no colon' => ['rotation'],
            'no key' => [':300'],
            'unknown key' => ['period:300'],
            'not a number' => ['rotation:abc'],
            'open range' => ['rotation:300-'],
        ];
    }
}
