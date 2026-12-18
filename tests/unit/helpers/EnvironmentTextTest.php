<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\EnvironmentText;

use function strlen;

final class EnvironmentTextTest extends Unit
{
    #[DataProvider('provideNormalize')]
    public function testNormalize(string $text, ?string $expected): void
    {
        $this->assertSame($expected, EnvironmentText::normalize($text));
    }

    /**
     * @return array<string, array{string, ?string}>
     */
    public static function provideNormalize(): array
    {
        return [
            'plain' => ['IkaLog on Windows', 'IkaLog on Windows'],
            'CRLF' => ["a\r\nb", "a\nb"],
            'CR' => ["a\rb", "a\nb"],
            'LF' => ["a\nb", "a\nb"],
            'surrounding blanks' => ["  \r\na\r\n  ", 'a'],
            'empty' => ['', null],
            'blank only' => [" \r\n\t ", null],
        ];
    }

    public function testHash(): void
    {
        $this->assertSame('ungWv48Bz+pBQUDeXa4iI7ADYaOWF3qctBD/YfIAFa0', EnvironmentText::hash('abc'));
    }

    public function testHashFitsTheColumn(): void
    {
        // environment.sha256sum is CHAR(43)
        $this->assertSame(43, strlen(EnvironmentText::hash("a\nb")));
    }
}
