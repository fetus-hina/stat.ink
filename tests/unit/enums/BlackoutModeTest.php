<?php

declare(strict_types=1);

namespace tests\enums;

use Codeception\Test\Unit;
use app\enums\BlackoutMode;

/**
 * Tests the names of BlackoutMode: only the not-friend setting reads differently for the details
 */
final class BlackoutModeTest extends Unit
{
    public function testOnlyNotFriendHasAnotherNameForTheDetails(): void
    {
        foreach (BlackoutMode::cases() as $mode) {
            if ($mode === BlackoutMode::NotFriend) {
                $this->assertNotSame($mode->imageLabel(), $mode->listLabel());
            } else {
                $this->assertSame($mode->imageLabel(), $mode->listLabel());
            }
        }
    }
}
