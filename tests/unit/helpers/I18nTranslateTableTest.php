<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use Override;
use TypeError;
use app\components\helpers\I18n;

use function array_keys;
use function file_exists;
use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;
use function var_export;

final class I18nTranslateTableTest extends Unit
{
    private ?string $path = null;

    #[Override]
    protected function _after(): void
    {
        if ($this->path !== null) {
            if (file_exists($this->path)) {
                unlink($this->path);
            }
            $this->path = null;
        }
    }

    public function testLoadTranslateTable(): void
    {
        $this->assertSame(
            [
                'Splat Zones' => 'ガチエリア',
                'Unknown' => '',
                '1' => 'one',
            ],
            I18n::loadTranslateTable($this->createFile([
                'Splat Zones' => 'ガチエリア',
                'Unknown' => '',
                '1' => 'one',
            ])),
        );
    }

    public function testLoadTranslateTableKeepsIntegerKeys(): void
    {
        $table = I18n::loadTranslateTable($this->createFile(['1' => 'one']));
        $this->assertSame([1], array_keys($table));
    }

    public function testLoadEmptyTranslateTable(): void
    {
        $this->assertSame([], I18n::loadTranslateTable($this->createFile([])));
    }

    /**
     * @dataProvider invalidTableProvider
     */
    public function testLoadInvalidTranslateTable(mixed $table): void
    {
        $this->expectException(TypeError::class);
        I18n::loadTranslateTable($this->createFile($table));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidTableProvider(): array
    {
        return [
            'not an array' => ['text'],
            'not a string' => [['Splat Zones' => null]],
        ];
    }

    private function createFile(mixed $table): string
    {
        $this->path = (string)tempnam(sys_get_temp_dir(), 'i18n');
        file_put_contents($this->path, '<?php return ' . var_export($table, true) . ";\n");

        return $this->path;
    }
}
