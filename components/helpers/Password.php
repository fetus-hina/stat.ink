<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use NoDiscard;
use SensitiveParameter;
use Yii;
use yii\helpers\ArrayHelper;

use function array_merge;
use function base64_encode;
use function defined;
use function hash;
use function password_hash;
use function password_needs_rehash;
use function password_verify;
use function rtrim;
use function str_starts_with;
use function substr;
use function version_compare;

use const PASSWORD_ARGON2I;
use const PASSWORD_ARGON2ID;
use const PASSWORD_BCRYPT;
use const PASSWORD_DEFAULT;
use const PHP_VERSION;

final class Password
{
    private static ?string $dummyHash = null;

    public static function hash(#[SensitiveParameter] string $password): string
    {
        $algo = self::currentAlgo();
        return password_hash(
            self::preprocess($password, $algo),
            $algo,
        );
    }

    #[NoDiscard('the result is the outcome of the check')]
    public static function verify(#[SensitiveParameter] string $password, string $hash): bool
    {
        return password_verify(
            self::preprocess($password, self::detectAlgorithm($hash)),
            $hash,
        );
    }

    /**
     * Returns a hash of a fixed string, for equalizing the timing of password
     * verification when there is no real hash to compare against
     */
    public static function dummyHash(): string
    {
        // Hashing takes as long as verifying, so the hash is cached to avoid
        // doubling the time of the first verification in a request
        return self::$dummyHash ??= TypeHelper::string(
            Yii::$app->cache->getOrSet(
                [__METHOD__, self::currentAlgo()],
                static fn (): string => self::hash('dummy-password-for-timing-equalization'),
                86400 * 30,
            ),
        );
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, self::currentAlgo());
    }

    private static function preprocess(#[SensitiveParameter] string $password, string $algo): string
    {
        if ($algo !== PASSWORD_BCRYPT) {
            return $password;
        }

        $hash = rtrim(base64_encode(hash('sha256', $password, true)), '=');
        return substr("{$hash}:{$password}", 0, 72);
    }

    private static function detectAlgorithm(string $hash): string
    {
        foreach (self::algoList() as $algoInfo) {
            foreach ($algoInfo['prefixes'] as $prefix) {
                if (str_starts_with($hash, $prefix)) {
                    return $algoInfo['algo'];
                }
            }
        }

        return PASSWORD_DEFAULT;
    }

    private static function currentAlgo(): string
    {
        // minimumPHP （最小バージョン実行環境）として定義された
        // バージョンで利用可能な最高のアルゴリズムを選択する
        // 7.1.x : PASSWORD_BCRYPT
        // 7.2.x : PASSWORD_ARGON2I
        // 7.3.x : PASSWORD_ARGON2ID
        // が選択されるはず
        $phpVersion = TypeHelper::stringOrNull(ArrayHelper::getValue(Yii::$app->params, 'minimumPHP')) ?? '7.1.0';
        foreach (self::algoList() as $algoInfo) {
            if (version_compare($phpVersion, $algoInfo['php'], '>=')) {
                return $algoInfo['algo'];
            }
        }
        return PASSWORD_DEFAULT;
    }

    /**
     * @return list<array{php: string, algo: string, prefixes: list<string>}>
     */
    private static function algoList(): array
    {
        // order: stronger to weaker
        return array_merge(
            version_compare(PHP_VERSION, '7.3.0', '>=') && defined('PASSWORD_ARGON2ID')
                ? [
                    [
                        'php' => '7.3.0',
                        'algo' => PASSWORD_ARGON2ID,
                        'prefixes' => [
                            '$argon2id$',
                        ],
                    ],
                ]
                : [],
            version_compare(PHP_VERSION, '7.2.0', '>=') && defined('PASSWORD_ARGON2I')
                ? [
                    [
                        'php' => '7.2.0',
                        'algo' => PASSWORD_ARGON2I,
                        'prefixes' => [
                            '$argon2i$',
                        ],
                    ],
                ]
                : [],
            [
                [
                    'php' => '5.5.0',
                    'algo' => PASSWORD_BCRYPT,
                    'prefixes' => [
                        '$2y$',
                        '$2x$',
                        '$2a$',
                        '$2b$',
                        '$2$',
                    ],
                ],
            ],
        );
    }
}
