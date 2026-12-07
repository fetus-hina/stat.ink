<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Closure;
use app\enums\BlackoutMode;

use function array_filter;
use function in_array;
use function range;
use function trim;

final class Blackout
{
    /**
     * @return array<int, int>
     */
    public static function getBlackoutTargetList(
        mixed $lobbyKey,
        BlackoutMode $mode,
        int|false $myPosition,
    ): array {
        if ($myPosition === false) {
            return [];
        }

        return match ($mode) {
            // 誰も黒塗りしない
            BlackoutMode::No => [],

            // プラベでは黒塗りしない
            // プラベ以外では自分以外全て黒塗り
            BlackoutMode::NotPrivate => $lobbyKey === 'private'
                ? []
                : self::createList([$myPosition]),

            // プラベでは黒塗りしない
            // タッグマッチ(3-4人)では味方チームを黒塗りしない
            // それ以外では自分以外を黒塗り
            BlackoutMode::NotFriend => match (true) {
                $lobbyKey === 'private' => [],
                $lobbyKey === 'squad_3' || $lobbyKey === 'squad_4' => $myPosition <= 4
                    ? self::createList([1, 2, 3, 4])
                    : self::createList([5, 6, 7, 8]),
                default => self::createList([$myPosition]),
            },

            // 自分以外黒塗り
            BlackoutMode::Always => self::createList([$myPosition]),
        };
    }

    /**
     * Whether a list of players shows the name of a player anonymized
     *
     * @param BlackoutMode $mode The setting of the owner of the data for the lists
     * @param bool|Closure(): bool $isForceBlackouted A closure to decide it only when needed, since it may cost a query
     * @param bool $isViewedByOwner The owner of the data is the one viewing it
     * @param bool $isFriend The player is known to be a friend of the owner (same team of a squad battle)
     */
    public static function isNameHidden(
        BlackoutMode $mode,
        ?string $name,
        bool $isMe,
        bool|Closure $isForceBlackouted,
        bool $isViewedByOwner,
        bool $isPrivate,
        bool $isFriend,
    ): bool {
        return match (true) {
            // The owner themself
            $isMe => false,

            // Requested to be blacked out everywhere
            $isForceBlackouted instanceof Closure ? $isForceBlackouted() : $isForceBlackouted => true,

            // Only the anonymized name can be shown
            trim($name ?? '') === '' => true,

            $isViewedByOwner => false,

            default => match ($mode) {
                BlackoutMode::No => false,
                BlackoutMode::NotPrivate => !$isPrivate,
                BlackoutMode::NotFriend => !$isPrivate && !$isFriend,
                BlackoutMode::Always => true,
            },
        };
    }

    /**
     * @param list<int> $except
     * @return array<int, int>
     */
    private static function createList(array $except): array
    {
        return array_filter(
            range(1, 8),
            static fn (int $pos): bool => !in_array($pos, $except, true),
        );
    }
}
