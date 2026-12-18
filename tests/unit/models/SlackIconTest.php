<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\models;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\models\Slack;

final class SlackIconTest extends Unit
{
    #[DataProvider('provideIsIconUrl')]
    public function testIsIconUrl(string $icon, bool $expected): void
    {
        $this->assertSame($expected, Slack::isIconUrl($icon));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function provideIsIconUrl(): array
    {
        return [
            'https' => ['https://example.com/icon.png', true],
            'scheme-relative' => ['//example.com/icon.png', true],
            'other scheme' => ['ftp://example.com/icon.png', true],
            'shortcode' => [':squid:', false],
            'starts with http' => ['httpbin', false],
            'empty' => ['', false],
        ];
    }
}
