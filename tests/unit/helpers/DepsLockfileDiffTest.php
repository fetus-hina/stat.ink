<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\DependencyChange;
use app\components\helpers\DepsLockfileDiff;

final class DepsLockfileDiffTest extends Unit
{
    public function testExtractGithubRepoFromHttpsUrl(): void
    {
        $this->assertSame(
            'cebe/markdown',
            DepsLockfileDiff::extractGithubRepo('https://github.com/cebe/markdown.git'),
        );
    }

    public function testExtractGithubRepoFromSshUrl(): void
    {
        $this->assertSame(
            'foo/bar',
            DepsLockfileDiff::extractGithubRepo('git@github.com:foo/bar.git'),
        );
    }

    public function testExtractGithubRepoReturnsNullForNonGithub(): void
    {
        $this->assertNull(DepsLockfileDiff::extractGithubRepo('https://gitlab.com/foo/bar.git'));
    }

    public function testExtractGithubRepoReturnsNullForNullInput(): void
    {
        $this->assertNull(DepsLockfileDiff::extractGithubRepo(null));
    }

    public function testDiffComposerPackagesDetectsVersionBump(): void
    {
        $old = [
            'packages' => [
                [
                    'name' => 'foo/bar',
                    'version' => '1.0.0',
                    'source' => ['url' => 'https://github.com/foo/bar.git'],
                ],
            ],
            'packages-dev' => [],
        ];
        $new = [
            'packages' => [
                [
                    'name' => 'foo/bar',
                    'version' => '1.1.0',
                    'source' => ['url' => 'https://github.com/foo/bar.git'],
                ],
            ],
            'packages-dev' => [],
        ];
        $this->assertEquals(
            [new DependencyChange('foo/bar', '1.0.0', '1.1.0', 'foo/bar')],
            DepsLockfileDiff::diffComposerPackages($old, $new),
        );
    }

    public function testDiffComposerPackagesDetectsAddedAndRemoved(): void
    {
        $old = [
            'packages' => [
                ['name' => 'a/removed', 'version' => '1.0.0'],
            ],
            'packages-dev' => [],
        ];
        $new = [
            'packages' => [
                ['name' => 'a/added', 'version' => '2.0.0'],
            ],
            'packages-dev' => [],
        ];
        $changes = DepsLockfileDiff::diffComposerPackages($old, $new);
        $this->assertCount(2, $changes);
        // Sorted alphabetically by name
        $this->assertSame('a/added', $changes[0]->name);
        $this->assertNull($changes[0]->oldVersion);
        $this->assertSame('2.0.0', $changes[0]->newVersion);
        $this->assertSame('a/removed', $changes[1]->name);
        $this->assertSame('1.0.0', $changes[1]->oldVersion);
        $this->assertNull($changes[1]->newVersion);
    }

    public function testDiffComposerPackagesIgnoresUnchanged(): void
    {
        $data = [
            'packages' => [
                ['name' => 'foo/bar', 'version' => '1.0.0'],
            ],
            'packages-dev' => [],
        ];
        $this->assertSame([], DepsLockfileDiff::diffComposerPackages($data, $data));
    }

    public function testDiffComposerPackagesIncludesDevPackages(): void
    {
        $old = [
            'packages' => [],
            'packages-dev' => [
                ['name' => 'foo/devtool', 'version' => '1.0.0'],
            ],
        ];
        $new = [
            'packages' => [],
            'packages-dev' => [
                ['name' => 'foo/devtool', 'version' => '1.0.1'],
            ],
        ];
        $changes = DepsLockfileDiff::diffComposerPackages($old, $new);
        $this->assertCount(1, $changes);
        $this->assertSame('foo/devtool', $changes[0]->name);
    }

    public function testDiffNpmPackagesDetectsVersionBump(): void
    {
        $old = [
            'packages' => [
                '' => ['name' => 'root'],
                'node_modules/react' => ['version' => '18.2.0'],
            ],
        ];
        $new = [
            'packages' => [
                '' => ['name' => 'root'],
                'node_modules/react' => ['version' => '18.3.0'],
            ],
        ];
        $this->assertEquals(
            [new DependencyChange('react', '18.2.0', '18.3.0')],
            DepsLockfileDiff::diffNpmPackages($old, $new),
        );
    }

    public function testDiffNpmPackagesSkipsNestedDependencies(): void
    {
        $old = [
            'packages' => [
                'node_modules/foo' => ['version' => '1.0.0'],
                'node_modules/foo/node_modules/bar' => ['version' => '2.0.0'],
            ],
        ];
        $new = [
            'packages' => [
                'node_modules/foo' => ['version' => '1.0.0'],
                'node_modules/foo/node_modules/bar' => ['version' => '3.0.0'],
            ],
        ];
        $this->assertSame([], DepsLockfileDiff::diffNpmPackages($old, $new));
    }

    public function testDiffNpmPackagesHandlesScopedPackages(): void
    {
        $old = ['packages' => [
            'node_modules/@scope/pkg' => ['version' => '1.0.0'],
        ],
        ];
        $new = ['packages' => [
            'node_modules/@scope/pkg' => ['version' => '1.1.0'],
        ],
        ];
        $changes = DepsLockfileDiff::diffNpmPackages($old, $new);
        $this->assertCount(1, $changes);
        $this->assertSame('@scope/pkg', $changes[0]->name);
        $this->assertSame('1.0.0', $changes[0]->oldVersion);
        $this->assertSame('1.1.0', $changes[0]->newVersion);
    }

    public function testIsDowngradeDetectsLowerVersion(): void
    {
        $this->assertTrue(DepsLockfileDiff::isDowngrade('v7.4.22', 'v6.4.51'));
        $this->assertTrue(DepsLockfileDiff::isDowngrade('8.1.11', '8.0.15'));
        $this->assertTrue(DepsLockfileDiff::isDowngrade('1.0.10', '1.0.9'));
    }

    public function testIsDowngradeReturnsFalseForUpgradeOrSameVersion(): void
    {
        $this->assertFalse(DepsLockfileDiff::isDowngrade('v7.4.22', 'v7.4.24'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('1.0.9', '1.0.10'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('1.0.0', '1.0.0'));
    }

    public function testIsDowngradeIgnoresPrefixAndMissingParts(): void
    {
        $this->assertFalse(DepsLockfileDiff::isDowngrade('1.0', 'v1.0.0'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('v1.0.0', '1.0'));
        $this->assertTrue(DepsLockfileDiff::isDowngrade('2.0', '1.9.9'));
    }

    public function testIsDowngradeHandlesPrereleases(): void
    {
        $this->assertTrue(DepsLockfileDiff::isDowngrade('2.0.0', '2.0.0-rc.1'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('2.0.0-rc.1', '2.0.0'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('2.0.0-beta.1', '2.0.0-rc.1'));
    }

    public function testIsDowngradeReturnsFalseForAddedOrRemovedPackage(): void
    {
        $this->assertFalse(DepsLockfileDiff::isDowngrade(null, '1.0.0'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('1.0.0', null));
    }

    public function testIsDowngradeReturnsFalseForNonNumericVersions(): void
    {
        $this->assertFalse(DepsLockfileDiff::isDowngrade('dev-master', '1.0.0'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('2.0.0', '2.x-dev'));
        $this->assertFalse(DepsLockfileDiff::isDowngrade('3.0.0', '2.1.x-dev'));
    }

    public function testIsDowngradeComparesPrereleaseNamedX(): void
    {
        $this->assertTrue(DepsLockfileDiff::isDowngrade('2.0.0', '1.0.0-x.1'));
    }

    public function testFindNpmDowngradesDetectsNestedDowngrade(): void
    {
        $old = ['packages' => [
            'node_modules/foo' => ['version' => '1.0.0'],
            'node_modules/foo/node_modules/bar' => ['version' => '3.2.0'],
        ],
        ];
        $new = ['packages' => [
            'node_modules/foo' => ['version' => '1.0.0'],
            'node_modules/foo/node_modules/bar' => ['version' => '3.0.0'],
        ],
        ];
        $this->assertEquals(
            [new DependencyChange('bar', '3.2.0', '3.0.0')],
            DepsLockfileDiff::findNpmDowngrades($old, $new),
        );
    }

    public function testFindNpmDowngradesIgnoresHoistingChanges(): void
    {
        $old = ['packages' => [
            'node_modules/foo' => ['version' => '2.1.0'],
            'node_modules/bar/node_modules/foo' => ['version' => '1.9.0'],
        ],
        ];
        $new = ['packages' => [
            'node_modules/foo' => ['version' => '1.9.0'],
            'node_modules/bar/node_modules/@scope/baz' => ['version' => '1.0.0'],
            'node_modules/baz/node_modules/foo' => ['version' => '2.1.0'],
        ],
        ];
        $this->assertSame([], DepsLockfileDiff::findNpmDowngrades($old, $new));
    }

    public function testFindNpmDowngradesComparesHighestVersions(): void
    {
        $old = ['packages' => [
            'node_modules/foo' => ['version' => '2.1.0'],
            'node_modules/bar/node_modules/foo' => ['version' => '1.0.0'],
        ],
        ];
        $new = ['packages' => [
            'node_modules/foo' => ['version' => '2.0.0'],
            'node_modules/bar/node_modules/foo' => ['version' => '1.0.0'],
        ],
        ];
        $this->assertEquals(
            [new DependencyChange('foo', '2.1.0', '2.0.0')],
            DepsLockfileDiff::findNpmDowngrades($old, $new),
        );
    }

    public function testFindNpmDowngradesIgnoresUpgradesAndRemovals(): void
    {
        $old = ['packages' => [
            '' => ['name' => 'root', 'version' => '1.0.0'],
            'node_modules/@scope/up' => ['version' => '1.0.0'],
            'node_modules/removed' => ['version' => '1.0.0'],
        ],
        ];
        $new = ['packages' => [
            '' => ['name' => 'root', 'version' => '0.1.0'],
            'node_modules/@scope/up' => ['version' => '1.1.0'],
            'node_modules/added' => ['version' => '1.0.0'],
        ],
        ];
        $this->assertSame([], DepsLockfileDiff::findNpmDowngrades($old, $new));
    }

    public function testNpmPackagesWithADigitOnlyNameKeepTheNameAsAString(): void
    {
        // PHP turns the array key "1" into an integer
        $old = ['packages' => ['node_modules/1' => ['version' => '2.0.0']]];
        $new = ['packages' => ['node_modules/1' => ['version' => '1.0.0']]];

        $this->assertEquals([new DependencyChange('1', '2.0.0', '1.0.0')], DepsLockfileDiff::diffNpmPackages($old, $new));
        $this->assertEquals([new DependencyChange('1', '2.0.0', '1.0.0')], DepsLockfileDiff::findNpmDowngrades($old, $new));
    }
}
