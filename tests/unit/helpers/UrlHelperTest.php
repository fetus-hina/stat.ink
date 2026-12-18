<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\UrlHelper;

final class UrlHelperTest extends Unit
{
    #[DataProvider('provideLastPathSegment')]
    public function testLastPathSegment(string $url, ?string $expected): void
    {
        $this->assertSame($expected, UrlHelper::lastPathSegment($url));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function provideLastPathSegment(): array
    {
        return [
            'advisory' => ['https://github.com/advisories/GHSA-grv7-fg5c-xmjg', 'GHSA-grv7-fg5c-xmjg'],
            'number' => ['https://www.npmjs.com/advisories/1234', '1234'],
            'trailing slash' => ['https://example.com/a/b/', 'b'],
            'query and fragment' => ['https://example.com/a/b?c=d#e', 'b'],
            'root' => ['https://example.com/', null],
            'no path' => ['https://example.com', null],
            'not a URL' => ['GHSA-grv7-fg5c-xmjg', null],
            'empty' => ['', null],
        ];
    }
}
