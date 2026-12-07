<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\db\Now;

/**
 * Adds the master of the COSE algorithms, which user_passkey refers to
 */
final class m261207_163113_cose_algorithm extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->createTable('{{%cose_algorithm}}', [
            // COSE algorithm identifier, app\enums\CoseAlgorithm
            'id' => $this->integer()->notNull(),
            // Name in the IANA "COSE Algorithms" registry
            'name' => $this->text()->notNull()->unique(),
            // Description in the registry
            'description' => $this->text()->notNull(),
            'created_at' => $this->timestampTZ(0)->notNull(),
            'updated_at' => $this->timestampTZ(0)->notNull(),

            'PRIMARY KEY ([[id]])',
        ]);

        // Every algorithm the IANA "COSE Algorithms" registry defines, those this server
        // does not offer included
        // https://www.iana.org/assignments/cose/cose.xhtml#algorithms (2026-12-07)
        $now = new Now();
        $this->batchInsert(
            '{{%cose_algorithm}}',
            ['id', 'name', 'description', 'created_at', 'updated_at'],
            array_map(
                static fn (array $row): array => [...$row, $now, $now],
                [
                    [-65535, 'RS1', 'RSASSA-PKCS1-v1_5 using SHA-1'],
                    [-65534, 'A128CTR', 'AES-CTR w/ 128-bit key'],
                    [-65533, 'A192CTR', 'AES-CTR w/ 192-bit key'],
                    [-65532, 'A256CTR', 'AES-CTR w/ 256-bit key'],
                    [-65531, 'A128CBC', 'AES-CBC w/ 128-bit key'],
                    [-65530, 'A192CBC', 'AES-CBC w/ 192-bit key'],
                    [-65529, 'A256CBC', 'AES-CBC w/ 256-bit key'],
                    [-268, 'ESB512', 'ECDSA using BrainpoolP512r1 curve and SHA-512'],
                    [-267, 'ESB384', 'ECDSA using BrainpoolP384r1 curve and SHA-384'],
                    [-266, 'ESB320', 'ECDSA using BrainpoolP320r1 curve and SHA-384'],
                    [-265, 'ESB256', 'ECDSA using BrainpoolP256r1 curve and SHA-256'],
                    [-264, 'KT256', 'KT256 XOF'],
                    [-263, 'KT128', 'KT128 XOF'],
                    [-262, 'TurboSHAKE256', 'TurboSHAKE256 XOF'],
                    [-261, 'TurboSHAKE128', 'TurboSHAKE128 XOF'],
                    [-260, 'WalnutDSA', 'WalnutDSA signature'],
                    [-259, 'RS512', 'RSASSA-PKCS1-v1_5 using SHA-512'],
                    [-258, 'RS384', 'RSASSA-PKCS1-v1_5 using SHA-384'],
                    [-257, 'RS256', 'RSASSA-PKCS1-v1_5 using SHA-256'],
                    [-53, 'Ed448', 'EdDSA using the Ed448 parameter set in [Section 5.2 of RFC 8032]'],
                    [-52, 'ESP512', 'ECDSA using P-521 curve and SHA-512'],
                    [-51, 'ESP384', 'ECDSA using P-384 curve and SHA-384'],
                    [-50, 'ML-DSA-87', 'CBOR Object Signing Algorithm for ML-DSA-87'],
                    [-49, 'ML-DSA-65', 'CBOR Object Signing Algorithm for ML-DSA-65'],
                    [-48, 'ML-DSA-44', 'CBOR Object Signing Algorithm for ML-DSA-44'],
                    [-47, 'ES256K', 'ECDSA using secp256k1 curve and SHA-256'],
                    [-46, 'HSS-LMS', 'HSS/LMS hash-based digital signature'],
                    [-45, 'SHAKE256', 'SHAKE-256 512-bit Hash Value'],
                    [-44, 'SHA-512', 'SHA-2 512-bit Hash'],
                    [-43, 'SHA-384', 'SHA-2 384-bit Hash'],
                    [-42, 'RSAES-OAEP w/ SHA-512', 'RSAES-OAEP w/ SHA-512'],
                    [-41, 'RSAES-OAEP w/ SHA-256', 'RSAES-OAEP w/ SHA-256'],
                    [-40, 'RSAES-OAEP w/ RFC 8017 default parameters', 'RSAES-OAEP w/ SHA-1'],
                    [-39, 'PS512', 'RSASSA-PSS w/ SHA-512'],
                    [-38, 'PS384', 'RSASSA-PSS w/ SHA-384'],
                    [-37, 'PS256', 'RSASSA-PSS w/ SHA-256'],
                    [-36, 'ES512', 'ECDSA w/ SHA-512'],
                    [-35, 'ES384', 'ECDSA w/ SHA-384'],
                    [-34, 'ECDH-SS + A256KW', 'ECDH SS w/ Concat KDF and AES Key Wrap w/ 256-bit key'],
                    [-33, 'ECDH-SS + A192KW', 'ECDH SS w/ Concat KDF and AES Key Wrap w/ 192-bit key'],
                    [-32, 'ECDH-SS + A128KW', 'ECDH SS w/ Concat KDF and AES Key Wrap w/ 128-bit key'],
                    [-31, 'ECDH-ES + A256KW', 'ECDH ES w/ Concat KDF and AES Key Wrap w/ 256-bit key'],
                    [-30, 'ECDH-ES + A192KW', 'ECDH ES w/ Concat KDF and AES Key Wrap w/ 192-bit key'],
                    [-29, 'ECDH-ES + A128KW', 'ECDH ES w/ Concat KDF and AES Key Wrap w/ 128-bit key'],
                    [-28, 'ECDH-SS + HKDF-512', 'ECDH SS w/ HKDF - generate key directly'],
                    [-27, 'ECDH-SS + HKDF-256', 'ECDH SS w/ HKDF - generate key directly'],
                    [-26, 'ECDH-ES + HKDF-512', 'ECDH ES w/ HKDF - generate key directly'],
                    [-25, 'ECDH-ES + HKDF-256', 'ECDH ES w/ HKDF - generate key directly'],
                    [-19, 'Ed25519', 'EdDSA using the Ed25519 parameter set in [Section 5.1 of RFC 8032]'],
                    [-18, 'SHAKE128', 'SHAKE-128 256-bit Hash Value'],
                    [-17, 'SHA-512/256', 'SHA-2 512-bit Hash truncated to 256-bits'],
                    [-16, 'SHA-256', 'SHA-2 256-bit Hash'],
                    [-15, 'SHA-256/64', 'SHA-2 256-bit Hash truncated to 64-bits'],
                    [-14, 'SHA-1', 'SHA-1 Hash'],
                    [-13, 'direct+HKDF-AES-256', 'Shared secret w/ AES-MAC 256-bit key'],
                    [-12, 'direct+HKDF-AES-128', 'Shared secret w/ AES-MAC 128-bit key'],
                    [-11, 'direct+HKDF-SHA-512', 'Shared secret w/ HKDF and SHA-512'],
                    [-10, 'direct+HKDF-SHA-256', 'Shared secret w/ HKDF and SHA-256'],
                    [-9, 'ESP256', 'ECDSA using P-256 curve and SHA-256'],
                    [-8, 'EdDSA', 'EdDSA'],
                    [-7, 'ES256', 'ECDSA w/ SHA-256'],
                    [-6, 'direct', 'Direct use of CEK'],
                    [-5, 'A256KW', 'AES Key Wrap w/ 256-bit key'],
                    [-4, 'A192KW', 'AES Key Wrap w/ 192-bit key'],
                    [-3, 'A128KW', 'AES Key Wrap w/ 128-bit key'],
                    [1, 'A128GCM', 'AES-GCM mode w/ 128-bit key, 128-bit tag'],
                    [2, 'A192GCM', 'AES-GCM mode w/ 192-bit key, 128-bit tag'],
                    [3, 'A256GCM', 'AES-GCM mode w/ 256-bit key, 128-bit tag'],
                    [4, 'HMAC 256/64', 'HMAC w/ SHA-256 truncated to 64 bits'],
                    [5, 'HMAC 256/256', 'HMAC w/ SHA-256'],
                    [6, 'HMAC 384/384', 'HMAC w/ SHA-384'],
                    [7, 'HMAC 512/512', 'HMAC w/ SHA-512'],
                    [10, 'AES-CCM-16-64-128', 'AES-CCM mode 128-bit key, 64-bit tag, 13-byte nonce'],
                    [11, 'AES-CCM-16-64-256', 'AES-CCM mode 256-bit key, 64-bit tag, 13-byte nonce'],
                    [12, 'AES-CCM-64-64-128', 'AES-CCM mode 128-bit key, 64-bit tag, 7-byte nonce'],
                    [13, 'AES-CCM-64-64-256', 'AES-CCM mode 256-bit key, 64-bit tag, 7-byte nonce'],
                    [14, 'AES-MAC 128/64', 'AES-MAC 128-bit key, 64-bit tag'],
                    [15, 'AES-MAC 256/64', 'AES-MAC 256-bit key, 64-bit tag'],
                    [24, 'ChaCha20/Poly1305', 'ChaCha20/Poly1305 w/ 256-bit key, 128-bit tag'],
                    [25, 'AES-MAC 128/128', 'AES-MAC 128-bit key, 128-bit tag'],
                    [26, 'AES-MAC 256/128', 'AES-MAC 256-bit key, 128-bit tag'],
                    [30, 'AES-CCM-16-128-128', 'AES-CCM mode 128-bit key, 128-bit tag, 13-byte nonce'],
                    [31, 'AES-CCM-16-128-256', 'AES-CCM mode 256-bit key, 128-bit tag, 13-byte nonce'],
                    [32, 'AES-CCM-64-128-128', 'AES-CCM mode 128-bit key, 128-bit tag, 7-byte nonce'],
                    [33, 'AES-CCM-64-128-256', 'AES-CCM mode 256-bit key, 128-bit tag, 7-byte nonce'],
                    [34, 'IV-GENERATION', 'For doing IV generation for symmetric algorithms.'],
                ],
            ),
        );

        $this->renameColumn('{{%user_passkey}}', 'algorithm', 'algorithm_id');
        $this->addForeignKey(
            'user_passkey_algorithm_id_fkey',
            '{{%user_passkey}}',
            'algorithm_id',
            '{{%cose_algorithm}}',
            'id',
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->dropForeignKey('user_passkey_algorithm_id_fkey', '{{%user_passkey}}');
        $this->renameColumn('{{%user_passkey}}', 'algorithm_id', 'algorithm');
        $this->dropTable('{{%cose_algorithm}}');

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%cose_algorithm}}',
            '{{%user_passkey}}',
        ];
    }
}
