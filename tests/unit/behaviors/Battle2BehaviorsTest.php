<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace tests\behaviors;

use Codeception\Test\Unit;
use DateTimeImmutable;
use app\components\behaviors\Battle2PeriodBehavior;
use app\components\behaviors\Battle2VersionBehavior;
use app\components\helpers\BattleHelper;
use app\components\helpers\db\Now;
use app\models\Battle2;
use app\models\SplatoonVersion2;
use yii\base\ModelEvent;
use yii\db\BaseActiveRecord;

final class Battle2BehaviorsTest extends Unit
{
    public function testTimeOfTakesTheFirstTime(): void
    {
        $this->assertSame(
            1_500_000_000,
            Battle2VersionBehavior::timeOf(new Now(), '', '2017-07-14T02:40:00+00:00', '2018-01-01T00:00:00+00:00')
                ?->getTimestamp(),
        );
        $this->assertNull(Battle2VersionBehavior::timeOf(null, new Now()));
    }

    public function testFillsTheVersionFromTheTimeOfTheBattle(): void
    {
        $battle = new Battle2(['end_at' => '2018-01-01T00:00:00+00:00']);
        $battle->detachBehaviors();
        $battle->attachBehavior('version', Battle2VersionBehavior::class);
        $battle->trigger(BaseActiveRecord::EVENT_BEFORE_INSERT, new ModelEvent());

        $version = SplatoonVersion2::findCurrentVersion(new DateTimeImmutable('2018-01-01T00:00:00+00:00'));
        $this->assertNotNull($version);
        $this->assertSame($version->id, $battle->version_id);
    }

    public function testKeepsTheGivenVersion(): void
    {
        $battle = new Battle2(['version_id' => 1, 'end_at' => '2018-01-01T00:00:00+00:00']);
        $battle->detachBehaviors();
        $battle->attachBehavior('version', Battle2VersionBehavior::class);
        $battle->trigger(BaseActiveRecord::EVENT_BEFORE_INSERT, new ModelEvent());

        $this->assertSame(1, $battle->version_id);
    }

    public function testFillsThePeriodFromTheStartTime(): void
    {
        $battle = new Battle2(['start_at' => '2018-01-01T01:00:00+00:00']);
        $battle->detachBehaviors();
        $battle->attachBehavior('period', Battle2PeriodBehavior::class);
        $battle->trigger(BaseActiveRecord::EVENT_BEFORE_VALIDATE, new ModelEvent());

        $this->assertSame(
            BattleHelper::calcPeriod2(new DateTimeImmutable('2018-01-01T01:00:00+00:00')->getTimestamp()),
            $battle->period,
        );
    }
}
