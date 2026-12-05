<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use app\enums\BlackoutMode;

use function array_filter;
use function in_array;
use function range;

final class Blackout
{
    /**
     * @return array<int, int>
     */
    public static function getBlackoutTargetList(
        mixed $lobbyKey,
        BlackoutMode $mode,
        mixed $myPosition,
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
     * @param array<mixed> $except
     * @return array<int, int>
     */
    private static function createList(array $except): array
    {
        return array_filter(
            range(1, 8),
            static fn ($pos): bool => !in_array($pos, $except),
        );
    }
}
