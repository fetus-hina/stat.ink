<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use app\components\helpers\Blackout;
use app\enums\BlackoutMode;

use function array_values;

final class BlackoutTest extends Unit
{
    public function testFalsyMyPositionReturnsEmpty(): void
    {
        $this->assertSame([], Blackout::getBlackoutTargetList(
            'standard',
            BlackoutMode::Always,
            false,
        ));
    }

    public function testNotBlackoutNeverBlacksOutAnyone(): void
    {
        $this->assertSame([], Blackout::getBlackoutTargetList(
            'standard',
            BlackoutMode::No,
            1,
        ));
    }

    public function testNotPrivateSkipsPrivateLobby(): void
    {
        $this->assertSame([], Blackout::getBlackoutTargetList(
            'private',
            BlackoutMode::NotPrivate,
            1,
        ));
    }

    public function testNotPrivateBlacksOutEveryoneElseInPublicLobby(): void
    {
        $result = array_values(Blackout::getBlackoutTargetList(
            'standard',
            BlackoutMode::NotPrivate,
            3,
        ));
        $this->assertSame([1, 2, 4, 5, 6, 7, 8], $result);
    }

    public function testNotFriendKeepsAlphaTeamWhenSelfIsAlpha(): void
    {
        // squad_4 in position 2 -> alpha team is 1..4, blackout 5..8.
        $result = array_values(Blackout::getBlackoutTargetList(
            'squad_4',
            BlackoutMode::NotFriend,
            2,
        ));
        $this->assertSame([5, 6, 7, 8], $result);
    }

    public function testNotFriendKeepsBravoTeamWhenSelfIsBravo(): void
    {
        $result = array_values(Blackout::getBlackoutTargetList(
            'squad_3',
            BlackoutMode::NotFriend,
            6,
        ));
        $this->assertSame([1, 2, 3, 4], $result);
    }

    public function testNotFriendInPrivateLobbyShowsAll(): void
    {
        $this->assertSame([], Blackout::getBlackoutTargetList(
            'private',
            BlackoutMode::NotFriend,
            5,
        ));
    }

    public function testNotFriendInNonSquadLobbyHidesEveryoneElse(): void
    {
        $result = array_values(Blackout::getBlackoutTargetList(
            'standard',
            BlackoutMode::NotFriend,
            2,
        ));
        $this->assertSame([1, 3, 4, 5, 6, 7, 8], $result);
    }

    public function testAlwaysBlacksOutEveryoneElse(): void
    {
        $result = array_values(Blackout::getBlackoutTargetList(
            'standard',
            BlackoutMode::Always,
            4,
        ));
        $this->assertSame([1, 2, 3, 5, 6, 7, 8], $result);
    }

    /**
     * @return array<string, array{BlackoutMode, bool, bool, bool}>
     */
    public static function nameSettingProvider(): array
    {
        // mode, isPrivate, isFriend, hidden
        return [
            'no' => [BlackoutMode::No, false, false, false],
            'not private, public' => [BlackoutMode::NotPrivate, false, true, true],
            'not private, private' => [BlackoutMode::NotPrivate, true, false, false],
            'not friend, other' => [BlackoutMode::NotFriend, false, false, true],
            'not friend, friend' => [BlackoutMode::NotFriend, false, true, false],
            'not friend, private' => [BlackoutMode::NotFriend, true, false, false],
            'always' => [BlackoutMode::Always, true, true, true],
        ];
    }

    #[DataProvider('nameSettingProvider')]
    public function testNameFollowsSettingOfOwner(
        BlackoutMode $mode,
        bool $isPrivate,
        bool $isFriend,
        bool $hidden,
    ): void {
        $this->assertSame($hidden, Blackout::isNameHidden(
            mode: $mode,
            name: 'Player',
            isMe: false,
            isForceBlackouted: false,
            isViewedByOwner: false,
            isPrivate: $isPrivate,
            isFriend: $isFriend,
        ));
    }

    public function testNameIsShownToOwner(): void
    {
        $this->assertFalse(Blackout::isNameHidden(
            mode: BlackoutMode::Always,
            name: 'Player',
            isMe: false,
            isForceBlackouted: false,
            isViewedByOwner: true,
            isPrivate: false,
            isFriend: false,
        ));
    }

    public function testNameOfUploaderIsAlwaysShown(): void
    {
        $this->assertFalse(Blackout::isNameHidden(
            mode: BlackoutMode::Always,
            name: 'Player',
            isMe: true,
            isForceBlackouted: true,
            isViewedByOwner: false,
            isPrivate: false,
            isFriend: false,
        ));
    }

    public function testForceBlackoutHidesNameEvenFromOwner(): void
    {
        $this->assertTrue(Blackout::isNameHidden(
            mode: BlackoutMode::No,
            name: 'Player',
            isMe: false,
            isForceBlackouted: true,
            isViewedByOwner: true,
            isPrivate: true,
            isFriend: true,
        ));
    }

    public function testForceBlackoutMayBeDecidedLazily(): void
    {
        $this->assertTrue(Blackout::isNameHidden(
            mode: BlackoutMode::No,
            name: 'Player',
            isMe: false,
            isForceBlackouted: static fn (): bool => true,
            isViewedByOwner: false,
            isPrivate: false,
            isFriend: false,
        ));
    }

    public function testForceBlackoutIsNotAskedForUploader(): void
    {
        // Asking may cost a query
        $this->assertFalse(Blackout::isNameHidden(
            mode: BlackoutMode::Always,
            name: 'Player',
            isMe: true,
            isForceBlackouted: function (): bool {
                $this->fail('Asked whether the uploader is blacked out');
            },
            isViewedByOwner: false,
            isPrivate: false,
            isFriend: false,
        ));
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function emptyNameProvider(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'spaces' => [' '],
        ];
    }

    #[DataProvider('emptyNameProvider')]
    public function testEmptyNameIsHiddenEvenFromOwner(?string $name): void
    {
        // Only the anonymized name can be shown
        $this->assertTrue(Blackout::isNameHidden(
            mode: BlackoutMode::No,
            name: $name,
            isMe: false,
            isForceBlackouted: false,
            isViewedByOwner: true,
            isPrivate: true,
            isFriend: true,
        ));
    }
}
