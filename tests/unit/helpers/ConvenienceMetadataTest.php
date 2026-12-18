<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use InvalidArgumentException;
use app\components\helpers\ConvenienceMetadata;

final class ConvenienceMetadataTest extends Unit
{
    private const string AAGUID_1 = 'ea9b8d66-4d01-1d21-3ce4-b6b48cb575d4';
    private const string AAGUID_2 = 'fbfc3007-154e-4ecc-8c0b-6e020557d7bd';

    /**
     * @param array<string, mixed> $entry
     */
    #[DataProvider('entryDataProvider')]
    public function testParseName(array $entry, ?string $expected): void
    {
        $this->assertSame($expected, ConvenienceMetadata::parseName($entry));
    }

    /**
     * @return array<string, array{array<string, mixed>, ?string}>
     */
    public static function entryDataProvider(): array
    {
        return [
            'en-US' => [
                ['friendlyNames' => ['ja-JP' => 'キー', 'en-US' => 'Key'], 'icon' => 'data:icon'],
                'Key',
            ],
            'trimmed' => [
                ['friendlyNames' => ['en-US' => '  Key  ']],
                'Key',
            ],
            'en-US is looked up case-insensitively' => [
                ['friendlyNames' => ['fr-FR' => 'Clé', 'en-us' => 'Key']],
                'Key',
            ],
            'en without a region' => [
                ['friendlyNames' => ['fr-FR' => 'Clé', 'en' => 'Key']],
                'Key',
            ],
            'the first usable name without English' => [
                ['friendlyNames' => ['fr-FR' => ' ', 'de-DE' => 'Schlüssel', 'it-IT' => 'Chiave']],
                'Schlüssel',
            ],
            'blank English falls back to another language' => [
                ['friendlyNames' => ['en-US' => '', 'de-DE' => 'Schlüssel']],
                'Schlüssel',
            ],
            'no name' => [
                ['friendlyNames' => [], 'icon' => 'data:icon'],
                null,
            ],
            'no friendlyNames' => [
                ['icon' => 'data:icon'],
                null,
            ],
            'friendlyNames is not an object' => [
                ['friendlyNames' => 'Key'],
                null,
            ],
        ];
    }

    #[DataProvider('serialDataProvider')]
    public function testParseSerial(string $text, ?int $expected): void
    {
        $this->assertSame($expected, ConvenienceMetadata::parseSerial($text));
    }

    /**
     * @return array<string, array{string, ?int}>
     */
    public static function serialDataProvider(): array
    {
        return [
            'number' => ['307', 307],
            'with a newline' => ["307\n", 307],
            'with spaces' => [' 307 ', 307],
            'one' => ['1', 1],
            'largest' => ['999999999999999999', 999999999999999999],
            'zero' => ['0', null],
            'leading zero' => ['0307', null],
            'negative' => ['-1', null],
            'too long' => ['1000000000000000000', null],
            'not a number' => ['abc', null],
            'empty' => ['', null],
        ];
    }

    #[DataProvider('isNewerDataProvider')]
    public function testIsNewer(int $serial, ?int $localSerial, bool $expected): void
    {
        $this->assertSame($expected, ConvenienceMetadata::isNewer($serial, $localSerial));
    }

    /**
     * @return array<string, array{int, ?int, bool}>
     */
    public static function isNewerDataProvider(): array
    {
        return [
            'no local copy' => [307, null, true],
            'newer' => [308, 307, true],
            'same' => [307, 307, false],
            'older' => [306, 307, false],
        ];
    }

    public function testParseBlob(): void
    {
        $result = ConvenienceMetadata::parseBlob([
            'no' => 307,
            self::AAGUID_1 => ['friendlyNames' => ['en-US' => 'Key'], 'icon' => 'data:icon'],
            'FBFC3007-154E-4ECC-8C0B-6E020557D7BD' => ['friendlyNames' => ['en-US' => 'Manager']],
            'not-an-aaguid' => ['friendlyNames' => ['en-US' => 'Invalid']],
            'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa' => ['friendlyNames' => []],
            'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb' => 'not an object',
        ]);

        $this->assertSame(307, $result['serial']);
        $this->assertSame(
            [
                self::AAGUID_1 => 'Key',
                self::AAGUID_2 => 'Manager',
            ],
            $result['names'],
        );
    }

    #[DataProvider('invalidBlobDataProvider')]
    public function testParseBlobRejectsInvalidBlob(mixed $blob): void
    {
        $this->expectException(InvalidArgumentException::class);
        ConvenienceMetadata::parseBlob($blob);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidBlobDataProvider(): array
    {
        $entry = ['friendlyNames' => ['en-US' => 'Key']];

        return [
            'not an object' => ['{}'],
            'a list' => [[$entry]],
            'empty object' => [[]],
            'no serial' => [[self::AAGUID_1 => $entry]],
            'serial is not an integer' => [['no' => '307', self::AAGUID_1 => $entry]],
            'serial is not positive' => [['no' => 0, self::AAGUID_1 => $entry]],
            'no entries' => [['no' => 307]],
            'no usable entries' => [['no' => 307, 'not-an-aaguid' => $entry]],
        ];
    }
}
