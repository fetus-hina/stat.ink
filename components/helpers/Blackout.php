<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use app\models\User;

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
        mixed $blackoutConfigValue,
        mixed $myPosition,
    ): array {
        if ($myPosition === false) {
            return [];
        }
        switch ($blackoutConfigValue) {
            // 誰も黒塗りしない
            case User::BLACKOUT_NOT_BLACKOUT:
                return [];

            // プラベでは黒塗りしない
            // プラベ以外では自分以外全て黒塗り
            case User::BLACKOUT_NOT_PRIVATE:
                if ($lobbyKey === 'private') {
                    return [];
                }
                return self::createList([$myPosition]);

            // プラベでは黒塗りしない
            // タッグマッチ(3-4人)では味方チームを黒塗りしない
            // それ以外では自分以外を黒塗り
            case User::BLACKOUT_NOT_FRIEND:
                if ($lobbyKey === 'private') {
                    return [];
                }
                if ($lobbyKey === 'squad_3' || $lobbyKey === 'squad_4') {
                    return $myPosition <= 4
                        ? self::createList([1, 2, 3, 4])
                        : self::createList([5, 6, 7, 8]);
                }
                return self::createList([$myPosition]);

            // 自分以外黒塗り
            case User::BLACKOUT_ALWAYS:
            default:
                return self::createList([$myPosition]);
        }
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
