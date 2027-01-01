<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use app\attributes\Behavior;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\components\helpers\WebAuthnHelper;
use app\enums\PasskeyStrength;
use app\models\UserPasskey;

use function array_map;
use function array_values;

use const SORT_ASC;

/**
 * Implements what gii does not generate for UserPasskey
 *
 * @property-read PasskeyStrength $strength
 */
#[InjectTo([UserPasskey::class])]
#[Behavior(TimestampBehavior::class)]
trait UserPasskeyCredentialTrait
{
    /**
     * Returns the raw (binary) credential IDs of the passkeys of the user
     *
     * @return list<string>
     */
    public static function findRawCredentialIds(int $userId): array
    {
        return array_values(array_map(
            static fn (self $passkey): string => WebAuthnHelper::base64UrlDecode($passkey->credential_id),
            self::find()->andWhere(['user_id' => $userId])->orderBy(['id' => SORT_ASC])->all(),
        ));
    }

    public function getStrength(): PasskeyStrength
    {
        return PasskeyStrength::ofKey($this->algorithm_id, $this->key_bits);
    }
}
