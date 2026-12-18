<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use Override;
use RuntimeException;
use app\components\helpers\EnvPlaceholder;

use function putenv;

final class EnvPlaceholderTest extends Unit
{
    private const string NAME = 'STATINK_TEST_ENV_PLACEHOLDER';

    #[Override]
    protected function _before(): void
    {
        putenv(self::NAME . '=secret');
    }

    #[Override]
    protected function _after(): void
    {
        putenv(self::NAME);
    }

    public function testExpand(): void
    {
        $this->assertSame(
            'https://example.com/?key=secret',
            EnvPlaceholder::expand('https://example.com/?key=[' . self::NAME . ']'),
        );
    }

    public function testExpandUrlEncodedBrackets(): void
    {
        $this->assertSame(
            'https://example.com/?key=secret&x=secret',
            EnvPlaceholder::expand('https://example.com/?key=%5B' . self::NAME . '%5D&x=%5b' . self::NAME . '%5d'),
        );
    }

    public function testExpandWithoutPlaceholders(): void
    {
        // Lowercase names are not placeholders
        $this->assertSame('https://example.com/[path]', EnvPlaceholder::expand('https://example.com/[path]'));
    }

    public function testExpandEmpty(): void
    {
        putenv(self::NAME . '=');
        $this->assertSame('key=', EnvPlaceholder::expand('key=[' . self::NAME . ']'));
    }

    public function testExpandUndefined(): void
    {
        $this->expectException(RuntimeException::class);
        EnvPlaceholder::expand('[STATINK_TEST_ENV_PLACEHOLDER_UNDEFINED]');
    }
}
