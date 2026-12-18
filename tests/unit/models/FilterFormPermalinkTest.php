<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use Yii;
use app\models\Battle2FilterForm;
use app\models\Battle3FilterForm;
use app\models\BattleFilterForm;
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

    public function testSplatoon1TermIsInFilterTimeZone(): void
    {
        $tz = Yii::$app->timeZone;
        try {
            Yii::$app->timeZone = 'Asia/Tokyo';

            // 2023-12-01 00:00 in New York is 14:00 in Tokyo; the blank end is left out
            $form = new BattleFilterForm();
            $form->term = 'term';
            $form->term_from = '2023-12-01 00:00:00';
            $form->timezone = 'America/New_York';

            $this->assertSame(
                [
                    'term' => 'term',
                    'term_from' => '2023-12-01 14:00:00',
                    'timezone' => 'Asia/Tokyo',
                ],
                $form->toPermLink(''),
            );
        } finally {
            Yii::$app->timeZone = $tz;
        }
    }

    public function testSplatoon2TermIsInFilterTimeZone(): void
    {
        $tz = Yii::$app->timeZone;
        try {
            Yii::$app->timeZone = 'Asia/Tokyo';

            $form = new Battle2FilterForm();
            $form->term = 'term';
            $form->term_from = '2023-12-01 00:00:00';
            $form->term_to = '2023-12-02 00:00:00';
            $form->timezone = 'America/New_York';

            $this->assertSame(
                [
                    'term' => 'term',
                    'term_from' => '2023-12-01 14:00:00',
                    'term_to' => '2023-12-02 14:00:00',
                    'timezone' => 'Asia/Tokyo',
                ],
                $form->toPermLink(''),
            );
        } finally {
            Yii::$app->timeZone = $tz;
        }
    }

    public function testYesterdayIsInFilterTimeZone(): void
    {
        $tz = Yii::$app->timeZone;
        $server = $_SERVER;
        try {
            Yii::$app->timeZone = 'Asia/Tokyo';
            // 2024-01-01 19:00 in Los Angeles, 2024-01-02 12:00 in Tokyo
            $_SERVER['REQUEST_TIME'] = 1704164400;

            // Yesterday in Los Angeles, written in Tokyo time
            $expected = [
                'term' => 'term',
                'term_from' => '2023-12-31 17:00:00',
                'term_to' => '2024-01-01 16:59:59',
                'timezone' => 'Asia/Tokyo',
            ];
            foreach ([new BattleFilterForm(), new Battle2FilterForm()] as $form) {
                $form->term = 'yesterday';
                $form->timezone = 'America/Los_Angeles';
                $this->assertSame($expected, $form->toPermLink(''), $form::class);
            }
        } finally {
            Yii::$app->timeZone = $tz;
            $_SERVER = $server;
        }
    }
}
