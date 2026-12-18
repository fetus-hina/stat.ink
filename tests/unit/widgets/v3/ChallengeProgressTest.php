<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\widgets\v3;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\widgets\v3\ChallengeProgress;
use yii\base\View;

/**
 * Tests that the progress keeps the wins and the losses within the challenge
 */
final class ChallengeProgressTest extends Unit
{
    #[DataProvider('provideCounts')]
    public function testCounter(int $win, int $lose, bool $isRankUpBattle, string $expected): void
    {
        $html = ChallengeProgress::widget([
            'win' => $win,
            'lose' => $lose,
            'isRankUpBattle' => $isRankUpBattle,
            // Not a web view: the widget renders the counter only, without the icons
            'view' => new View(),
        ]);

        $this->assertStringContainsString("<div>{$expected}</div>", $html);
    }

    /**
     * @return array<string, array{int, int, bool, string}>
     */
    public static function provideCounts(): array
    {
        return [
            'within the challenge' => [2, 1, false, '2 - 1'],
            'the most wins and losses' => [5, 3, false, '5 - 3'],
            'beyond the most' => [6, 4, false, '5 - 3'],
            'negative' => [-1, -1, false, '0 - 0'],
            'beyond the most wins of a rank-up battle' => [4, 0, true, '3 - 0'],
        ];
    }
}
