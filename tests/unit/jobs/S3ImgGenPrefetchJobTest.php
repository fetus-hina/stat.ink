<?php

declare(strict_types=1);

namespace tests\jobs;

use Codeception\Test\Unit;
use app\components\jobs\S3ImgGenPrefetchJob;
use yii\queue\Queue;

use function ob_get_clean;
use function ob_start;

/**
 * Tests that S3ImgGenPrefetchJob skips what it cannot prefetch
 */
final class S3ImgGenPrefetchJobTest extends Unit
{
    public function testSkipsAnUnknownType(): void
    {
        $this->assertSame('', $this->runJob('unknown'));
    }

    public function testSkipsAMissingItem(): void
    {
        $this->assertSame('', $this->runJob('battle'));
        $this->assertSame('', $this->runJob('salmon'));
    }

    private function runJob(string $type): string
    {
        $job = new S3ImgGenPrefetchJob([
            'type' => $type,
            'uuid' => '00000000-0000-0000-0000-000000000000',
        ]);

        ob_start();
        $job->execute($this->createMock(Queue::class));
        return (string)ob_get_clean();
    }
}
