<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use app\enums\BlackoutMode;
use app\models\User;

/**
 * Tests User::getBlackoutMode() and User::getBlackoutListMode(), which turn the stored settings into the enum
 */
final class UserBlackoutModeTest extends Unit
{
    public function testReturnsTheStoredSettings(): void
    {
        foreach (BlackoutMode::cases() as $mode) {
            $user = new User();
            $user->blackout = $mode->value;
            $user->blackout_list = $mode->value;

            $this->assertSame($mode, $user->getBlackoutMode());
            $this->assertSame($mode, $user->getBlackoutListMode());
        }
    }

    public function testUnknownSettingsBlackOutEveryoneElse(): void
    {
        $user = new User();
        $user->blackout = 'unknown';
        $user->blackout_list = 'unknown';

        $this->assertSame(BlackoutMode::Always, $user->getBlackoutMode());
        $this->assertSame(BlackoutMode::Always, $user->getBlackoutListMode());
    }

    public function testNoImageSettingBlacksOutEveryoneElse(): void
    {
        // An unsaved user, before the default of the column applies
        $this->assertSame(BlackoutMode::Always, new User()->getBlackoutMode());
    }

    public function testNoListSettingBlacksOutEveryoneElse(): void
    {
        $user = new User();
        $user->blackout_list = null;

        $this->assertSame(BlackoutMode::Always, $user->getBlackoutListMode());
    }
}
