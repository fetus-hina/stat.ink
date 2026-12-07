<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\PrefixedKey;

final class PrefixedKeyTest extends Unit
{
    public function testSplitsTheMatchingPrefixFromTheKey(): void
    {
        $this->assertSame(['@', 'shooter'], PrefixedKey::split('@shooter', '@'));
        $this->assertSame(['+', 'splashbomb'], PrefixedKey::split('+splashbomb', '@', '+', '*', '~'));
        $this->assertSame(['~v', '2.0'], PrefixedKey::split('~v2.0', 'v', '~v'));
    }

    public function testKeepsAValueWithoutAPrefix(): void
    {
        $this->assertSame(['', 'wakaba'], PrefixedKey::split('wakaba', '@', '+', '*', '~'));
        $this->assertSame(['', 'v2'], PrefixedKey::split('v2'));
        $this->assertSame(['', ''], PrefixedKey::split('', '@'));
    }

    public function testTakesTheFirstPrefixGiven(): void
    {
        $this->assertSame(['~', 'v1'], PrefixedKey::split('~v1', '~', '~v'));
        $this->assertSame(['~v', '1'], PrefixedKey::split('~v1', '~v', '~'));
    }

    public function testJoinIsWhatSplitUndoes(): void
    {
        $value = PrefixedKey::join(PrefixedKey::VERSION_GROUP, '2.0');
        $this->assertSame('~v2.0', $value);
        $this->assertSame(
            [PrefixedKey::VERSION_GROUP, '2.0'],
            PrefixedKey::split($value, PrefixedKey::VERSION, PrefixedKey::VERSION_GROUP),
        );
        $this->assertSame(
            [PrefixedKey::WEAPON_TYPE, 'shooter'],
            PrefixedKey::split(PrefixedKey::join(PrefixedKey::WEAPON_TYPE, 'shooter'), ...PrefixedKey::WEAPON_PREFIXES),
        );
    }

    public function testGivesAnEmptyKeyForThePrefixAlone(): void
    {
        $this->assertSame(['@', ''], PrefixedKey::split('@', '@'));
    }
}
