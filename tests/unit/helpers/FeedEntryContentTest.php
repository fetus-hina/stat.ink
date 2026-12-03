<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\FeedEntryContent;
use app\models\Battle3;
use app\models\Salmon3;

use function array_map;

final class FeedEntryContentTest extends Unit
{
    public function testDefinitionList(): void
    {
        $this->assertSame(
            '<dl><dt>Stage</dt><dd>Museum d&#039;Alfonsino</dd><dt>K &amp; D</dt><dd>1 &lt; 2</dd></dl>',
            FeedEntryContent::definitionList([
                ['Stage', "Museum d'Alfonsino"],
                ['Mode', null],
                ['K & D', '1 < 2'],
            ]),
        );
    }

    public function testDefinitionListWithoutValues(): void
    {
        $this->assertSame('', FeedEntryContent::definitionList([]));
        $this->assertSame('', FeedEntryContent::definitionList([['Mode', null]]));
    }

    public function testSummary(): void
    {
        $this->assertSame(
            'Result: Won | Kills / Deaths: 7 / 5',
            FeedEntryContent::summary([
                ['Result', 'Won'],
                ['Mode', null],
                ['Kills / Deaths', '7 / 5'],
            ]),
        );
        $this->assertSame('', FeedEntryContent::summary([['Mode', null]]));
    }

    public function testSummaryIsEscaped(): void
    {
        // The description of RSS and the summary of Atom (type="html") are HTML
        $this->assertSame(
            'Stage: Talerfisch &amp; Pock | Name: &lt;b&gt;',
            FeedEntryContent::summary([
                ['Stage', 'Talerfisch & Pock'],
                ['Name', '<b>'],
            ]),
        );
    }

    public function testTitle(): void
    {
        // The title of Atom is type="html", while the title of RSS is plain text
        $this->assertSame('Tom &amp; &lt;b&gt;', FeedEntryContent::title('Tom & <b>', 'atom'));
        $this->assertSame('Tom & <b>', FeedEntryContent::title('Tom & <b>', 'rss'));
    }

    public function testLatestByPlayedAt(): void
    {
        $battles = [
            // Not known when it was played: the creation time is used
            new Battle3(['id' => 1, 'end_at' => null, 'created_at' => '2026-05-05 06:45:55+09']),
            new Battle3(['id' => 2, 'end_at' => '2026-06-20 13:26:28+09', 'created_at' => '2026-06-20 13:26:29+09']),
            new Battle3(['id' => 3, 'end_at' => '2025-06-11 02:01:14+09', 'created_at' => '2026-07-01 00:00:00+09']),
            new Battle3(['id' => 5, 'end_at' => '2026-06-20 13:26:28+09', 'created_at' => '2026-06-20 13:26:30+09']),
        ];

        $this->assertSame(
            [5, 2, 1],
            array_map(
                static fn (Battle3 $model): int => $model->id,
                FeedEntryContent::latestByPlayedAt($battles, 3),
            ),
        );
    }

    public function testLatestByPlayedAtOfJobs(): void
    {
        $jobs = [
            new Salmon3(['id' => 1, 'start_at' => '2026-05-05 06:00:00+09', 'created_at' => '2026-05-05 06:10:00+09']),
            new Salmon3(['id' => 2, 'start_at' => null, 'created_at' => '2026-05-05 06:05:00+09']),
        ];

        $this->assertSame(
            [2, 1],
            array_map(
                static fn (Salmon3 $model): int => $model->id,
                FeedEntryContent::latestByPlayedAt($jobs, 50),
            ),
        );
    }
}
