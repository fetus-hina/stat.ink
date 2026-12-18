<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\api\v3\s3s\usage;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use TypeError;
use app\actions\api\v3\s3s\usage\UsageRow;

use function array_map;
use function usort;

final class UsageRowTest extends Unit
{
    public function testFromRow(): void
    {
        $row = UsageRow::fromRow([
            'date' => '2022-12-11',
            'version' => '0.2.5',
            'battles' => '8',
            'users' => 1,
        ]);

        $this->assertSame('2022-12-11', $row->date);
        $this->assertSame('0.2.5', $row->version);
        $this->assertSame(8, $row->battles);
        $this->assertSame(1, $row->users);
    }

    /**
     * @param array<mixed> $row
     */
    #[DataProvider('invalidRowProvider')]
    public function testFromRowRejectsInvalidRow(array $row): void
    {
        $this->expectException(TypeError::class);
        UsageRow::fromRow($row);
    }

    /**
     * @return array<string, array{array<mixed>}>
     */
    public static function invalidRowProvider(): array
    {
        $valid = [
            'date' => '2022-12-11',
            'version' => '0.2.5',
            'battles' => 8,
            'users' => 1,
        ];

        return [
            'null version' => [[...$valid, 'version' => null]],
            'non-integer battles' => [[...$valid, 'battles' => '8.5']],
            'null users' => [[...$valid, 'users' => null]],
        ];
    }

    public function testCompare(): void
    {
        $rows = [
            new UsageRow('2022-12-12', '0.1.0', 1, 1),
            new UsageRow('2022-12-11', '0.4.10', 1, 1),
            new UsageRow('2022-12-11', '0.4.9', 1, 1),
            // Equal to 0.4.9 for version_compare(), ordered by strcmp()
            new UsageRow('2022-12-11', '0-4-9', 1, 1),
        ];
        usort($rows, UsageRow::compare(...));

        $this->assertSame(
            [
                '2022-12-11 0-4-9',
                '2022-12-11 0.4.9',
                '2022-12-11 0.4.10',
                '2022-12-12 0.1.0',
            ],
            array_map(static fn (UsageRow $row): string => "{$row->date} {$row->version}", $rows),
        );
    }
}
