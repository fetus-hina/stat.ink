<?php

declare(strict_types=1);

namespace tests\models;

use Codeception\Test\Unit;
use LogicException;
use app\models\User;

/**
 * Tests User::getId(), the ID of IdentityInterface
 */
final class UserGetIdTest extends Unit
{
    public function testReturnsTheId(): void
    {
        $user = new User();
        $user->id = 42;

        $this->assertSame(42, $user->getId());
    }

    public function testReturnsTheIdOfAnIntegerString(): void
    {
        $user = new User();
        $user->setAttribute('id', '42');

        $this->assertSame(42, $user->getId());
    }

    public function testThrowsWithoutAnId(): void
    {
        $this->expectException(LogicException::class);

        (new User())->getId();
    }
}
