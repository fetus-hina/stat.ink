<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use function str_starts_with;
use function strlen;
use function substr;

/**
 * A key of a filter whose prefix tells what it is a key of, such as "@shooter" for a weapon type
 */
final class PrefixedKey
{
    public const string GAME_MODE = '@';
    public const string RANK_GROUP = '~';
    public const string VERSION = 'v';
    public const string VERSION_GROUP = '~v';

    public const string WEAPON_TYPE = '@';
    public const string MAIN_WEAPON = '~';
    public const string SUB_WEAPON = '+';
    public const string SPECIAL_WEAPON = '*';

    /**
     * The prefixes of a weapon filter, which has the key of a weapon without one
     */
    public const array WEAPON_PREFIXES = [
        self::WEAPON_TYPE,
        self::MAIN_WEAPON,
        self::SUB_WEAPON,
        self::SPECIAL_WEAPON,
    ];

    private function __construct()
    {
    }

    /**
     * Prefixes the key, as split() takes it apart
     */
    public static function join(string $prefix, string $key): string
    {
        return $prefix . $key;
    }

    /**
     * Splits the value into the first of the prefixes that it starts with and the key after it
     *
     * The prefix is '' and the key is the value itself when it starts with none of them.
     *
     * @return array{string, string}
     */
    public static function split(string $value, string ...$prefixes): array
    {
        foreach ($prefixes as $prefix) {
            if ($prefix !== '' && str_starts_with($value, $prefix)) {
                return [$prefix, substr($value, strlen($prefix))];
            }
        }

        return ['', $value];
    }
}
