<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\Version;

final class VersionTest extends Unit
{
    /**
     * @param array{string, string, int}|null $expected
     */
    #[DataProvider('provideRevisionLines')]
    public function testParseRevisionLine(string|false $line, ?array $expected): void
    {
        $this->assertSame($expected, Version::parseRevisionLine($line));
    }

    /**
     * @return array<string, array{string|false, array{string, string, int}|null}>
     */
    public static function provideRevisionLines(): array
    {
        $hash = '0f0a79be5c0f0a79be5c0f0a79be5c0f0a79be5c';
        return [
            'hash, short hash and raw date' => [
                "{$hash}:0f0a79be5:1796839490 +0900",
                [$hash, '0f0a79be5', 1796839490],
            ],
            'no output' => [false, null],
            'empty' => ['', null],
            'two fields' => ["{$hash}:0f0a79be5", null],
            'four fields' => ["{$hash}:0f0a79be5:1796839490:x", null],
            'empty date' => ["{$hash}:0f0a79be5:", null],
            'date not a number' => ["{$hash}:0f0a79be5:Thu Dec 10 2026", null],
        ];
    }
}
