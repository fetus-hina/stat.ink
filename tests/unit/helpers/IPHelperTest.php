<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use Override;
use app\components\helpers\IPHelper;

final class IPHelperTest extends Unit
{
    /**
     * @var array<string, mixed>
     */
    private array $server;

    #[Override]
    protected function _before(): void
    {
        $this->server = $_SERVER;
    }

    #[Override]
    protected function _after(): void
    {
        $_SERVER = $this->server;
    }

    public function testGetRemotePort(): void
    {
        $_SERVER['REMOTE_PORT'] = '54321';
        $this->assertSame(54321, IPHelper::getRemotePort());

        $_SERVER['REMOTE_PORT'] = 443;
        $this->assertSame(443, IPHelper::getRemotePort());
    }

    public function testGetRemotePortUnavailable(): void
    {
        unset($_SERVER['REMOTE_PORT']);
        $this->assertNull(IPHelper::getRemotePort());

        $_SERVER['REMOTE_PORT'] = 'invalid';
        $this->assertNull(IPHelper::getRemotePort());
    }
}
