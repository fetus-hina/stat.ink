<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\ListViewHelper;
use app\enums\ListView;

final class ListViewHelperTest extends Unit
{
    public function testRedirectParams(): void
    {
        $this->assertSame(
            [
                'screen_name' => 'foo',
                'filter' => ['rule' => 'area'],
                0 => 'show-v2/user',
            ],
            ListViewHelper::redirectParams('show-v2/user', [
                'screen_name' => 'foo',
                'v' => 'simple',
                'filter' => ['rule' => 'area'],
            ]),
        );
    }

    public function testRedirectParamsReplacesTheRoute(): void
    {
        // A query parameter named 0 does not change the route
        $this->assertSame(
            [0 => 'show/user'],
            ListViewHelper::redirectParams('show/user', [0 => 'site/robots', 'v' => 'standard']),
        );
    }

    public function testDetectPrefersTheCookie(): void
    {
        $this->assertSame(ListView::Standard, ListViewHelper::detect('standard', 'iPhone'));
        $this->assertSame(ListView::Simple, ListViewHelper::detect('simple', 'Windows NT 10.0'));
    }

    public function testDetectByUserAgent(): void
    {
        foreach (['iPhone', 'iPod touch', 'Linux; Android 16', 'Windows Phone 10.0'] as $mobile) {
            $this->assertSame(ListView::Simple, ListViewHelper::detect(null, "Mozilla/5.0 ({$mobile})"), $mobile);
        }

        $this->assertSame(ListView::Standard, ListViewHelper::detect(null, 'Mozilla/5.0 (Windows NT 10.0)'));
        $this->assertSame(ListView::Standard, ListViewHelper::detect(null, null));
    }

    public function testDetectIgnoresInvalidCookie(): void
    {
        $this->assertSame(ListView::Simple, ListViewHelper::detect('bogus', 'iPhone'));
        $this->assertSame(ListView::Standard, ListViewHelper::detect(['simple'], null));
    }
}
