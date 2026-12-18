<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use app\components\helpers\GearConfiguration3Fingerprint;
use app\models\Ability3;

/**
 * Tests GearConfiguration3Fingerprint::calc()
 *
 * The fingerprints are stored in the database, so the expected values pin them: a change of the calculation
 * would split the same configuration into two.
 */
final class GearConfiguration3FingerprintTest extends Unit
{
    public function testEmptyConfiguration(): void
    {
        $this->assertSame(
            'cf56eced-26f4-510d-87db-d5bf19851725',
            GearConfiguration3Fingerprint::calc(null, null, []),
        );
    }

    public function testConfiguration(): void
    {
        $this->assertSame(
            'ef922710-27e5-5814-9462-503c803f7791',
            GearConfiguration3Fingerprint::calc(
                null,
                self::ability('ink_saver_main'),
                [self::ability('run_speed_up'), null, self::ability('swim_speed_up')],
            ),
        );
    }

    public function testUsesOnlyFirstThreeSecondaries(): void
    {
        $primary = self::ability('ink_saver_main');
        $secondaries = [self::ability('run_speed_up'), null, self::ability('swim_speed_up')];

        $this->assertSame(
            GearConfiguration3Fingerprint::calc(null, $primary, $secondaries),
            GearConfiguration3Fingerprint::calc(
                null,
                $primary,
                [...$secondaries, self::ability('quick_respawn')],
            ),
        );
    }

    public function testOrderOfSecondariesMatters(): void
    {
        $this->assertNotSame(
            GearConfiguration3Fingerprint::calc(
                null,
                null,
                [self::ability('run_speed_up'), self::ability('swim_speed_up')],
            ),
            GearConfiguration3Fingerprint::calc(
                null,
                null,
                [self::ability('swim_speed_up'), self::ability('run_speed_up')],
            ),
        );
    }

    private static function ability(string $key): Ability3
    {
        return new Ability3(['key' => $key]);
    }
}
