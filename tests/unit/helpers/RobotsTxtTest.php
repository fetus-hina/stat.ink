<?php

/**
 * @copyright Copyright (C) 2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\RobotsTxt;

use function explode;

final class RobotsTxtTest extends Unit
{
    public function testDisallowsEverythingOutsideProduction(): void
    {
        $this->assertSame("User-agent: *\nDisallow: /", RobotsTxt::content(false));
    }

    public function testAllowsPublicPagesInProduction(): void
    {
        $content = RobotsTxt::content(true);
        $this->assertStringStartsWith("User-agent: *\nDisallow: /api/internal/\n", $content);

        // The first group is that of all crawlers, which may read the pages except the listed ones
        $lines = explode("\n", explode("\n\n", $content)[0]);
        $this->assertContains('Disallow: /user/', $lines);
        $this->assertNotContains('Disallow: /', $lines);
    }
}
