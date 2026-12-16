<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\DependencyChange;

final class DependencyChangeTest extends Unit
{
    public function testWithersKeepTheOtherValues(): void
    {
        $change = (new DependencyChange('foo/bar', '1.0.0', '1.1.0'))
            ->withRepo('foo/bar')
            ->withReleaseNotes('Fixed');

        $this->assertEquals(new DependencyChange('foo/bar', '1.0.0', '1.1.0', 'foo/bar', 'Fixed'), $change);
    }

    public function testWithersDoNotChangeTheOriginal(): void
    {
        $change = new DependencyChange('foo/bar', '1.0.0', '1.1.0');
        $change->withRepo('foo/bar');

        $this->assertNull($change->repo);
    }

    #[DataProvider('provideDowngrades')]
    public function testIsDowngrade(?string $oldVersion, ?string $newVersion, bool $expected): void
    {
        $this->assertSame($expected, (new DependencyChange('foo', $oldVersion, $newVersion))->isDowngrade());
    }

    /**
     * @return array<string, array{?string, ?string, bool}>
     */
    public static function provideDowngrades(): array
    {
        return [
            'downgrade' => ['1.1.0', '1.0.0', true],
            'upgrade' => ['1.0.0', '1.1.0', false],
            'added' => [null, '1.0.0', false],
            'removed' => ['1.0.0', null, false],
        ];
    }

    public function testDescribeAnUpdate(): void
    {
        $this->assertSame(
            ['- foo/bar: 1.0.0 -> 1.1.0 (https://github.com/foo/bar)'],
            (new DependencyChange('foo/bar', '1.0.0', '1.1.0', 'foo/bar'))->describe(100),
        );
    }

    public function testDescribeAnAddedAndARemovedPackage(): void
    {
        $this->assertSame(['- added: (none) -> 1.0.0'], (new DependencyChange('added', null, '1.0.0'))->describe(100));
        $this->assertSame(['- removed: 1.0.0 -> (removed)'], (new DependencyChange('removed', '1.0.0', null))->describe(100));
    }

    public function testDescribeQuotesTheReleaseNotes(): void
    {
        $this->assertSame(
            [
                '- foo: 1.0.0 -> 1.1.0',
                '  Release notes for 1.1.0:',
                '  > Fixed A',
                '  > Fixed B',
            ],
            (new DependencyChange('foo', '1.0.0', '1.1.0', null, "Fixed A\nFixed B"))->describe(100),
        );
    }

    public function testDescribeTruncatesLongReleaseNotes(): void
    {
        $this->assertSame(
            [
                '- foo: 1.0.0 -> 1.1.0',
                '  Release notes for 1.1.0:',
                '  > 12345',
                '  > ... (truncated)',
            ],
            (new DependencyChange('foo', '1.0.0', '1.1.0', null, '1234567890'))->describe(5),
        );
    }

    public function testDescribeSkipsEmptyReleaseNotes(): void
    {
        $this->assertSame(['- foo: 1.0.0 -> 1.1.0'], (new DependencyChange('foo', '1.0.0', '1.1.0', null, ''))->describe(100));
    }
}
