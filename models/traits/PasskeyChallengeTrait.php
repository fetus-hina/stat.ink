<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use RuntimeException;
use Yii;
use app\attributes\Behavior;
use app\attributes\ExternalRules;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyPurpose;
use app\models\PasskeyChallenge;
use yii\db\Expression;

use function array_column;
use function implode;
use function is_array;
use function random_bytes;
use function vsprintf;

/**
 * Actions should use PasskeyChallengeStore, which keeps the token in the session.
 */
#[InjectTo([PasskeyChallenge::class])]
#[Behavior(TimestampBehavior::class)]
#[ExternalRules(ExternalRules::APPEND, 'purposeRules')]
trait PasskeyChallengeTrait
{
    /**
     * Seconds a challenge stays valid (the browser-side timeout is 60 seconds)
     */
    public const int TTL = 300;

    /**
     * Stores a new challenge
     *
     * @param string $challenge the raw (binary) challenge
     * @param int|null $userId the user the challenge is bound to, if logged in
     * @param array<string, mixed>|null $payload data to restore on take()
     */
    public static function create(
        PasskeyPurpose $purpose,
        string $challenge,
        ?int $userId,
        ?array $payload = null,
    ): self {
        $model = Yii::createObject([
            'class' => self::class,
            'token' => WebAuthnHelper::base64UrlEncode(random_bytes(32)),
            'purpose' => $purpose->value,
            'user_id' => $userId,
            'challenge' => WebAuthnHelper::base64UrlEncode($challenge),
            'payload' => $payload,
            'expires_at' => new Expression(
                'NOW() + CAST(:ttl AS INTEGER) * INTERVAL \'1 second\'',
                [':ttl' => self::TTL],
            ),
        ]);
        if (!$model->save()) {
            throw new RuntimeException('Failed to store the passkey challenge');
        }

        return $model;
    }

    /**
     * Deletes and returns the challenge; only one caller can take it
     *
     * Returns null if there is no such challenge, it has expired, or it was
     * issued for another purpose or user.
     */
    public static function take(string $token, PasskeyPurpose $purpose, ?int $userId): ?self
    {
        $db = static::getDb();
        $row = $db
            ->createCommand(
                vsprintf('DELETE FROM %s WHERE %s RETURNING *', [
                    $db->quoteTableName(static::tableName()),
                    implode(' AND ', [
                        '[[token]] = :token',
                        '[[purpose]] = :purpose',
                        '[[user_id]] IS NOT DISTINCT FROM CAST(:user_id AS INTEGER)',
                        '[[expires_at]] > NOW()',
                    ]),
                ]),
                [
                    ':token' => $token,
                    ':purpose' => $purpose->value,
                    ':user_id' => $userId,
                ],
            )
            ->queryOne();
        if (!is_array($row)) {
            return null;
        }

        $model = static::instantiate($row);
        static::populateRecord($model, $row);
        return $model;
    }

    public static function deleteExpired(): void
    {
        static::deleteAll(['<=', 'expires_at', new Expression('NOW()')]);
    }

    /**
     * @return list<array<mixed>>
     */
    private function purposeRules(): array
    {
        return [
            [['purpose'], 'in',
                'range' => array_column(PasskeyPurpose::cases(), 'value'),
            ],
        ];
    }
}
