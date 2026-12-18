<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use Override;
use app\components\db\Connection;
use app\components\helpers\DbConfigFile;

use function file_put_contents;
use function is_file;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class DbConfigFileTest extends Unit
{
    private ?string $path = null;

    #[Override]
    protected function _after(): void
    {
        if ($this->path !== null && is_file($this->path)) {
            unlink($this->path);
        }
    }

    public function testRendersConfigOfConnection(): void
    {
        $this->assertSame(
            [
                'class' => Connection::class,
                'dsn' => 'pgsql:host=devdb2;port=5432;dbname=statink_test',
                'username' => 'statink',
                'password' => 'secret',
                'charset' => 'UTF-8',
                'enableSchemaCache' => true,
                'schemaCache' => 'schemaCache',
            ],
            $this->load(DbConfigFile::render('devdb2', 'statink_test', 'statink', 'secret')),
        );
    }

    public function testKeepsSpecialCharactersOfPassword(): void
    {
        $password = 'a\'b"c\\d$e';
        $config = $this->load(DbConfigFile::render('localhost', 'statink', 'statink', $password));
        $this->assertSame($password, $config['password'] ?? null);
    }

    public function testDeclaresStrictTypes(): void
    {
        $this->assertStringStartsWith(
            "<?php\n\ndeclare(strict_types=1);\n\nreturn [\n",
            DbConfigFile::render('localhost', 'statink', 'statink', 'secret'),
        );
    }

    /**
     * @return array<mixed>
     */
    private function load(string $php): array
    {
        $this->path = (string)tempnam(sys_get_temp_dir(), 'dbconfig');
        file_put_contents($this->path, $php);
        $config = require $this->path;
        $this->assertIsArray($config);
        return $config;
    }
}
