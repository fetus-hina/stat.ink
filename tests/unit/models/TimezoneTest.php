<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use Yii;
use app\models\Timezone;

final class TimezoneTest extends Unit
{
    public function testFindDateTimeZone(): void
    {
        $tz = Yii::$app->timeZone;
        try {
            Yii::$app->timeZone = 'Asia/Tokyo';

            // A registered identifier
            $this->assertSame('America/New_York', Timezone::findDateTimeZone('America/New_York')->getName());

            // Anything else falls back to the application's time zone
            $this->assertSame('Asia/Tokyo', Timezone::findDateTimeZone('Mars/Olympus_Mons')->getName());
            $this->assertSame('Asia/Tokyo', Timezone::findDateTimeZone(null)->getName());
            $this->assertSame('Asia/Tokyo', Timezone::findDateTimeZone('')->getName());
            $this->assertSame('Asia/Tokyo', Timezone::findDateTimeZone(['America/New_York'])->getName());
        } finally {
            Yii::$app->timeZone = $tz;
        }
    }
}
