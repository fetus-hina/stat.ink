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
use yii\db\Query;

/**
 * Stores the public keys of the passkeys as COSE keys, with their algorithms and sizes
 *
 * lbuchs/webauthn stored them as PEM, which cannot hold an ML-DSA key. The PEM
 * column is kept (nullable, no longer written) until the new one has proven itself.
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
        $this->alterColumn('{{%user_passkey}}', 'public_key', $this->text()->null());

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        // The passkeys registered after this migration have no PEM key, and
        // lbuchs/webauthn cannot verify them. Deleting them could leave a user
        // with no way to sign in, so the migration is not reverted then.
        $count = new Query()
            ->from('{{%user_passkey}}')
            ->where(['public_key' => null])
            ->count('*', $this->db);
        if ($count > 0) {
            echo "{$count} passkeys have no PEM key; this migration cannot be reverted.\n";
            return false;
        }

        $this->alterColumn('{{%user_passkey}}', 'public_key', $this->text()->notNull());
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
