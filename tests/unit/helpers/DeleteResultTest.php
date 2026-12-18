<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\db\DeleteResult;

final class DeleteResultTest extends Unit
{
    #[DataProvider('provideIsDeleted')]
    public function testIsDeleted(int|false $result, bool $expected): void
    {
        $this->assertSame($expected, DeleteResult::isDeleted($result));
    }

    /**
     * @return array<string, array{int|false, bool}>
     */
    public static function provideIsDeleted(): array
    {
        return [
            'one row' => [1, true],
            'some rows' => [3, true],
            'no row' => [0, false],
            'failed' => [false, false],
        ];
    }
}
