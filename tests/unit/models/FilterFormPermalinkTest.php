<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\models\Battle3FilterForm;
use app\models\Salmon3FilterForm;

final class FilterFormPermalinkTest extends Unit
{
    public function testBattleCopiesSetConditions(): void
    {
        $form = new Battle3FilterForm();
        $form->lobby = 'xmatch';
        $form->rule = ' area ';
        $form->map = '';
        $form->played_with = 'abc';

        $this->assertSame(
            [
                'f[lobby]' => 'xmatch',
                'f[rule]' => 'area',
                'f[played_with]' => 'abc',
            ],
            $form->toPermLink(),
        );
        $this->assertSame(
            [
                'lobby' => 'xmatch',
                'rule' => 'area',
                'played_with' => 'abc',
            ],
            $form->toPermLink(''),
        );
    }

    public function testBattleSpecifiedTerm(): void
    {
        $form = new Battle3FilterForm();
        $form->term = 'term';
        $form->term_from = '2024-01-01T00:00:00+00:00';
        $form->term_to = '2024-01-02T00:00:00+00:00';

        $this->assertSame(
            [
                'term' => 'term',
                'term_from' => '@1704067200',
                'term_to' => '@1704153600',
            ],
            $form->toPermLink(''),
        );
    }

    public function testBattleOtherTermIsKept(): void
    {
        $form = new Battle3FilterForm();
        $form->played_with_side = 'good-guys';
        $form->term = 'unknown';

        $this->assertSame(
            [
                'played_with_side' => 'good-guys',
                'term' => 'unknown',
            ],
            $form->toPermLink(''),
        );
    }

    public function testSalmonSpecifiedTerm(): void
    {
        $form = new Salmon3FilterForm();
        $form->lobby = 'normal';
        $form->term = 'term';
        $form->term_from = '2024-01-01T00:00:00+00:00';
        $form->term_to = '2024-01-02T00:00:00+00:00';

        $this->assertSame(
            [
                'f[lobby]' => 'normal',
                'f[term]' => 'term',
                'f[term_from]' => '@1704067200',
                'f[term_to]' => '@1704153600',
            ],
            $form->toPermLink(),
        );
    }

    public function testSalmonOtherTermIsKept(): void
    {
        $form = new Salmon3FilterForm();
        $form->result = 'cleared';
        $form->term = 'unknown';

        $this->assertSame(
            [
                'result' => 'cleared',
                'term' => 'unknown',
            ],
            $form->toPermLink(''),
        );
    }
}
