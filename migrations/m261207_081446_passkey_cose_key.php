<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\PasskeyPublicKey;
use app\components\helpers\TypeHelper;
use app\components\helpers\WebAuthnHelper;
use app\enums\CoseAlgorithm;
use yii\db\Query;

/**
 * Stores the public keys of the passkeys as COSE keys, with their algorithms and sizes
 *
 * web-auth/webauthn-lib reads COSE keys. The PEM keys lbuchs/webauthn stored stay
 * in public_key, which goes on being written: it is the standard form any library
 * reads, should the passkeys move to another one.
 */
final class m261207_081446_passkey_cose_key extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->addColumns('{{%user_passkey}}', [
            // base64url of the COSE_Key (RFC 9052)
            'cose_key' => $this->text()->null(),
            // COSE algorithm identifier, app\enums\CoseAlgorithm
            'algorithm' => $this->integer()->null(),
            // Size of the key in bits: the modulus for RSA, the curve for the
            // elliptic curves; NULL for ML-DSA, whose algorithm names its parameter set
            'key_bits' => $this->integer()->null(),
        ]);

        $query = new Query()
            ->select(['id', 'public_key'])
            ->from('{{%user_passkey}}')
            ->orderBy(['id' => SORT_ASC]);
        foreach ($query->each(100, $this->db) as $row) {
            $row = TypeHelper::array($row);
            $id = TypeHelper::int($row['id'] ?? null);
            try {
                [
                    'coseKey' => $coseKey,
                    'algorithm' => $algorithm,
                    'keyBits' => $keyBits,
                ] = PasskeyPublicKey::fromPem(TypeHelper::string($row['public_key'] ?? null));
            } catch (InvalidArgumentException $e) {
                // Names the row, to be fixed by hand before this migration is run again
                throw new InvalidArgumentException("Unable to convert the key of passkey #{$id}", 0, $e);
            }

            $this->update(
                '{{%user_passkey}}',
                [
                    'cose_key' => WebAuthnHelper::base64UrlEncode($coseKey),
                    'algorithm' => $algorithm->value,
                    'key_bits' => $keyBits,
                ],
                ['id' => $id],
            );
        }

        $this->alterColumn('{{%user_passkey}}', 'cose_key', $this->text()->notNull());
        $this->alterColumn('{{%user_passkey}}', 'algorithm', $this->integer()->notNull());

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        // lbuchs/webauthn verifies only ES256, EdDSA and RS256. Deleting the passkeys
        // of the other algorithms could leave a user with no way to sign in, so the
        // migration is not reverted then.
        $count = new Query()
            ->from('{{%user_passkey}}')
            ->where([
                'not',
                [
                    'algorithm' => [
                        CoseAlgorithm::ES256->value,
                        CoseAlgorithm::EdDSA->value,
                        CoseAlgorithm::RS256->value,
                    ],
                ],
            ])
            ->count('*', $this->db);
        if ($count > 0) {
            echo "{$count} passkeys use an algorithm lbuchs/webauthn cannot verify; this migration cannot be reverted.\n";
            return false;
        }

        $this->dropColumns('{{%user_passkey}}', ['cose_key', 'algorithm', 'key_bits']);

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%user_passkey}}',
        ];
    }
}
