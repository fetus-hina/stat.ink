<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use DateInterval;
use DateTimeInterface;
use LogicException;
use Override;
use Yii;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\TypeHelper;
use app\models\UserAuthKey;
use yii\base\Behavior;
use yii\base\Model;
use yii\helpers\StringHelper;

use function ceil;
use function defined;
use function hash;
use function password_hash;
use function rtrim;
use function sprintf;

use const PASSWORD_ARGON2I;
use const PASSWORD_ARGON2ID;
use const PASSWORD_BCRYPT;

/**
 * @extends Behavior<UserAuthKey>
 */
final class UserAuthKeyBehavior extends Behavior
{
    public const int RAW_KEY_BITS = 256;

    public static function raw2hint(string $input): string
    {
        return hash('crc32b', $input, false);
    }

    /**
     * @return array<string, callable|string>
     */
    #[Override]
    public function events(): array
    {
        return [
            Model::EVENT_BEFORE_VALIDATE => 'fillAuthKeyAttributes',
        ];
    }

    /**
     * Issues a new key, and fills its hint, its hash and its expiry
     */
    public function fillAuthKeyAttributes(): void
    {
        $owner = TypeHelper::instanceOf($this->owner, UserAuthKey::class);

        // "raw", but Base64'ed
        $raw_key = $this->generateRawKey();

        $owner->auth_key_raw = $raw_key;

        // hint for finding
        $owner->auth_key_hint = static::raw2hint($raw_key);

        [$algo, $algoOptions] = $this->getHashOptions();

        // hashed token
        $owner->auth_key_hash = password_hash($raw_key, $algo, $algoOptions);

        $owner->expires_at = DateTimeHelper::now()
            ->add(new DateInterval(sprintf('PT%dS', UserAuthKey::VALID_PERIOD)))
            ->format(DateTimeInterface::ATOM);
    }

    protected function generateRawKey(): string
    {
        $security = Yii::$app->security;
        $bytes = (int)ceil(static::RAW_KEY_BITS / 8);
        $binary = $security->generateRandomKey($bytes);
        return rtrim(StringHelper::base64UrlEncode($binary), '=');
    }

    /**
     * @return array{string, array<string, int>}
     */
    private function getHashOptions(): array
    {
        return match (true) {
            defined('PASSWORD_ARGON2ID'), defined('PASSWORD_ARGON2I') => [
                match (true) {
                    defined('PASSWORD_ARGON2ID') => PASSWORD_ARGON2ID,
                    defined('PASSWORD_ARGON2I') => PASSWORD_ARGON2I,
                    default => throw new LogicException(),
                },
                [
                    'memory_cost' => 1024,
                    'time_cost' => 2,
                    'threads' => 2,
                ],
            ],
            default => [PASSWORD_BCRYPT, []],
        };
    }
}
