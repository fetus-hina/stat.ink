<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\actions\stage;

use Codeception\Test\Unit;
use app\actions\stage\MonthAction;
use app\components\helpers\Battle as BattleHelper;
use app\components\helpers\TypeHelper;

use function date_default_timezone_get;
use function date_default_timezone_set;
use function strtotime;

final class MonthActionTest extends Unit
{
    public function testPeriodRange(): void
    {
        // The month is in UTC+6, whatever the default time zone is
        $expected = [
            BattleHelper::calcPeriod(TypeHelper::int(strtotime('2016-01-01T00:00:00+06:00'))),
            BattleHelper::calcPeriod(TypeHelper::int(strtotime('2016-01-31T23:59:59+06:00'))),
        ];

        $tz = date_default_timezone_get();
        try {
            foreach (['UTC', 'Asia/Tokyo', 'America/Los_Angeles'] as $zone) {
                date_default_timezone_set($zone);
                $this->assertSame($expected, MonthAction::periodRange(2016, 1), $zone);
            }
        } finally {
            date_default_timezone_set($tz);
        }
    }

    public function testPeriodRangeOfDecember(): void
    {
        $this->assertSame(
            [
                BattleHelper::calcPeriod(TypeHelper::int(strtotime('2015-12-01T00:00:00+06:00'))),
                BattleHelper::calcPeriod(TypeHelper::int(strtotime('2015-12-31T23:59:59+06:00'))),
            ],
            MonthAction::periodRange(2015, 12),
        );
    }
}
