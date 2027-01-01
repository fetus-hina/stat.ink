<?php

/**
 * @copyright Copyright (C) 2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\PreflightHeaders;

final class PreflightHeadersTest extends Unit
{
    public function testCreate(): void
    {
        $this->assertSame(
            [
                'Access-Control-Allow-Headers' => 'Accept, Authorization, Content-Type, Origin, X-Requested-With',
                'Access-Control-Allow-Methods' => 'GET, HEAD, OPTIONS',
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Max-Age' => '86400',
                'Allow' => 'GET, HEAD, OPTIONS',
            ],
            PreflightHeaders::create(['GET', 'HEAD', 'OPTIONS']),
        );
    }
}
