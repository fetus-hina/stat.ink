<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\GitHelper;

/**
 * Tests GitHelper::parseEarliestTimestamp(), which reads the history of a file from `git log --follow`
 */
final class GitHelperTest extends Unit
{
    public function testEarliestOfTheAuthorAndCommitTimes(): void
    {
        $this->assertSame(1000, GitHelper::parseEarliestTimestamp([
            '@3000 3500',
            'M	models/Foo.php',
            '',
            '@2000 2100',
            'M	models/Foo.php',
            '',
            '@1000 1200',
            'A	models/Foo.php',
        ]));
    }

    public function testFollowsTheRenames(): void
    {
        $this->assertSame(1000, GitHelper::parseEarliestTimestamp([
            '@3000 3000',
            'R097	models/Old.php	models/Foo.php',
            '',
            '@1000 1000',
            'A	models/Old.php',
        ]));
    }

    public function testStopsAtTheCopy(): void
    {
        // The file was made from a copy of another file, whose history is not of this file
        $this->assertSame(2000, GitHelper::parseEarliestTimestamp([
            '@3000 3000',
            'M	models/Foo.php',
            '',
            '@2000 2000',
            'C091	models/Other.php	models/Foo.php',
            '',
            '@1000 1000',
            'A	models/Other.php',
        ]));
    }

    public function testNoHistory(): void
    {
        $this->assertNull(GitHelper::parseEarliestTimestamp([]));
        $this->assertNull(GitHelper::parseEarliestTimestamp(['']));
    }
}
