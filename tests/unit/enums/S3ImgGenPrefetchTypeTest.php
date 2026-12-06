<?php

declare(strict_types=1);

namespace tests\enums;

use Codeception\Test\Unit;
use app\enums\S3ImgGenPrefetchType;

/**
 * Tests the paths of the images that s3-img-gen serves for each kind
 */
final class S3ImgGenPrefetchTypeTest extends Unit
{
    public function testUrlPaths(): void
    {
        $this->assertSame('results', S3ImgGenPrefetchType::Battle->urlPath());
        $this->assertSame('salmon', S3ImgGenPrefetchType::Salmon->urlPath());
    }

    public function testValuesOfTheQueuedJobs(): void
    {
        // Jobs in the queue keep these values across deploys
        $this->assertSame(S3ImgGenPrefetchType::Battle, S3ImgGenPrefetchType::from('battle'));
        $this->assertSame(S3ImgGenPrefetchType::Salmon, S3ImgGenPrefetchType::from('salmon'));
    }
}
