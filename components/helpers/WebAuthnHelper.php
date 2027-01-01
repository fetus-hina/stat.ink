<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers;

use Cose\Algorithm\Manager;
use InvalidArgumentException;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Throwable;
use Uri\WhatWg\Url as WhatWgUrl;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;
use Yii;
use app\components\webauthn\UntrustedAttestationStatementSupport;
use app\enums\CoseAlgorithm;

use function array_filter;
use function array_map;
use function array_values;
use function bin2hex;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function random_bytes;
use function strlen;
use function strtolower;
use function substr;

final class WebAuthnHelper
{
    private const array ALLOWED_TRANSPORTS = ['usb', 'nfc', 'ble', 'internal', 'hybrid', 'smart-card'];

    private const int CHALLENGE_LENGTH = 32;
    private const int TIMEOUT_MSEC = 60000;

    /**
     * The attestation formats besides "none" (the IANA registry of WebAuthn attestation statement formats)
     */
    private const array UNTRUSTED_ATTESTATION_FORMATS = [
        'packed',
        'tpm',
        'android-key',
        'android-safetynet',
        'fido-u2f',
        'apple',
        'compound',
    ];

    // An http origin is accepted only for this RP ID (development)
    private const string INSECURE_RP_ID = 'localhost';

    public static function getRpId(): string
    {
        return self::rpIdOf(TypeHelper::stringOrNull(Yii::$app->request->hostName));
    }

    /**
     * Returns the RP ID for the host of the request: the host in lower case, as the
     * browsers compare it with the origin
     */
    public static function rpIdOf(?string $hostName): string
    {
        return $hostName !== null && $hostName !== '' ? strtolower($hostName) : 'stat.ink';
    }

    public static function generateChallenge(): string
    {
        return random_bytes(self::CHALLENGE_LENGTH);
    }

    /**
     * Builds the options of navigator.credentials.create()
     *
     * The same options must be built again to verify the response: the
     * algorithms, the challenge and the user handle are checked against them.
     *
     * @param string $challenge the raw (binary) challenge
     * @param string $userHandle the raw (binary) user handle
     * @param list<string> $excludeCredentialIds the raw (binary) credential IDs
     */
    public static function creationOptions(
        string $rpId,
        string $challenge,
        string $userHandle,
        string $userName,
        string $userDisplayName,
        array $excludeCredentialIds = [],
    ): PublicKeyCredentialCreationOptions {
        return PublicKeyCredentialCreationOptions::create(
            // The name is deprecated; the serialized options take the RP ID for it
            rp: PublicKeyCredentialRpEntity::create('', $rpId),
            user: PublicKeyCredentialUserEntity::create($userName, $userHandle, $userDisplayName),
            challenge: $challenge,
            pubKeyCredParams: array_map(
                static fn (CoseAlgorithm $alg): PublicKeyCredentialParameters => PublicKeyCredentialParameters::createPk(
                    $alg->value,
                ),
                CoseAlgorithm::supported(),
            ),
            authenticatorSelection: AuthenticatorSelectionCriteria::create(
                userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
            ),
            // The AAGUID names the passkey; the attestation itself is not trusted
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_DIRECT,
            excludeCredentials: self::descriptors($excludeCredentialIds),
            timeout: self::TIMEOUT_MSEC,
        );
    }

    /**
     * Returns the display name of the user in the creation options: the name, or the screen name without one
     */
    public static function userDisplayName(string $screenName, string $name): string
    {
        return $name !== '' ? $name : $screenName;
    }

    /**
     * Builds the options of navigator.credentials.get() to sign in with any passkey of the site
     *
     * The user verification is required, so that a security key without a PIN is
     * refused by the browser, not by the server after the user has touched it.
     *
     * @param string $challenge the raw (binary) challenge
     */
    public static function loginRequestOptions(string $rpId, string $challenge): PublicKeyCredentialRequestOptions
    {
        return self::requestOptions(
            rpId: $rpId,
            challenge: $challenge,
            allowCredentialIds: [],
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
        );
    }

    /**
     * Builds the options of navigator.credentials.get() to verify the user again, with their passkeys
     *
     * @param string $challenge the raw (binary) challenge
     * @param list<string> $allowCredentialIds the raw (binary) credential IDs of the user
     */
    public static function reauthRequestOptions(
        string $rpId,
        string $challenge,
        array $allowCredentialIds,
    ): PublicKeyCredentialRequestOptions {
        return self::requestOptions(
            rpId: $rpId,
            challenge: $challenge,
            allowCredentialIds: $allowCredentialIds,
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
        );
    }

    /**
     * Builds the options of navigator.credentials.get()
     *
     * @param string $challenge the raw (binary) challenge
     * @param list<string> $allowCredentialIds the raw (binary) credential IDs
     */
    public static function requestOptions(
        string $rpId,
        string $challenge,
        array $allowCredentialIds,
        string $userVerification,
    ): PublicKeyCredentialRequestOptions {
        return PublicKeyCredentialRequestOptions::create(
            challenge: $challenge,
            rpId: $rpId,
            allowCredentials: self::descriptors($allowCredentialIds),
            userVerification: $userVerification,
            timeout: self::TIMEOUT_MSEC,
        );
    }

    /**
     * Converts the options to the JSON the browser scripts take ({"publicKey": {...}})
     *
     * The binary values are encoded as base64url.
     *
     * @return array{publicKey: array<string, mixed>}
     */
    public static function toJson(PublicKeyCredentialOptions $options): array
    {
        $normalized = self::serializer()->normalize($options, 'json', [
            AbstractObjectNormalizer::SKIP_NULL_VALUES => true,
        ]);
        if (!is_array($normalized)) {
            throw new InvalidArgumentException('Unable to normalize the options');
        }

        /** @var array<string, mixed> $normalized */
        return ['publicKey' => $normalized];
    }

    /**
     * Parses the response of navigator.credentials.create()
     *
     * @param string $clientDataJson base64url
     * @param string $attestationObject base64url
     * @throws InvalidArgumentException if the data is malformed
     */
    public static function loadAttestationResponse(
        string $clientDataJson,
        string $attestationObject,
    ): AuthenticatorAttestationResponse {
        try {
            $response = self::serializer()->denormalize(
                [
                    'clientDataJSON' => $clientDataJson,
                    'attestationObject' => $attestationObject,
                ],
                AuthenticatorAttestationResponse::class,
                'json',
            );
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Malformed attestation response', 0, $e);
        }

        return $response;
    }

    /**
     * Parses the response of navigator.credentials.get()
     *
     * @param string $clientDataJson base64url
     * @param string $authenticatorData base64url
     * @param string $signature base64url
     * @param string|null $userHandle base64url
     * @throws InvalidArgumentException if the data is malformed
     */
    public static function loadAssertionResponse(
        string $clientDataJson,
        string $authenticatorData,
        string $signature,
        ?string $userHandle,
    ): AuthenticatorAssertionResponse {
        try {
            $response = self::serializer()->denormalize(
                [
                    'clientDataJSON' => $clientDataJson,
                    'authenticatorData' => $authenticatorData,
                    'signature' => $signature,
                    'userHandle' => $userHandle,
                ],
                AuthenticatorAssertionResponse::class,
                'json',
            );
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Malformed assertion response', 0, $e);
        }

        return $response;
    }

    public static function attestationValidator(string $rpId): AuthenticatorAttestationResponseValidator
    {
        return AuthenticatorAttestationResponseValidator::create(
            self::ceremonyStepManagerFactory($rpId)->creationCeremony(),
        );
    }

    public static function assertionValidator(string $rpId): AuthenticatorAssertionResponseValidator
    {
        return AuthenticatorAssertionResponseValidator::create(
            self::ceremonyStepManagerFactory($rpId)->requestCeremony(),
        );
    }

    /**
     * Returns the origins the responses may come from
     *
     * The https origin of the RP ID is allowed, and so is the origin of the
     * request if its host is the RP ID: with https, on any port, or with http
     * only for localhost (development). A request PHP sees as http on another
     * port, as when TLS ends at a proxy, comes from https on that port.
     *
     * @param string|null $hostInfo the origin of the request (scheme, host and port)
     * @return list<string>
     */
    public static function allowedOrigins(string $rpId, ?string $hostInfo): array
    {
        $origins = ['https://' . $rpId];
        $url = $hostInfo !== null ? WhatWgUrl::parse($hostInfo) : null;
        if ($url === null || $url->getAsciiHost() !== $rpId) {
            return $origins;
        }

        // As the browser serializes it: the host in lower case, no default port
        $port = $url->getPort();
        $hostPort = $port !== null ? "{$rpId}:{$port}" : $rpId;
        $origin = match ($url->getScheme()) {
            'https' => "https://{$hostPort}",
            // http only for development, or seen by PHP when TLS ends at a proxy
            'http' => $rpId === self::INSECURE_RP_ID
                ? "http://{$hostPort}"
                : ($port !== null ? "https://{$hostPort}" : null),
            default => null,
        };

        return $origin !== null && $origin !== $origins[0]
            ? [...$origins, $origin]
            : $origins;
    }

    public static function generateUserHandleBase64(): string
    {
        return self::base64UrlEncode(random_bytes(64));
    }

    public static function base64UrlEncode(string $binary): string
    {
        return Base64UrlSafe::encodeUnpadded($binary);
    }

    public static function base64UrlDecode(string $encoded): string
    {
        return Base64UrlSafe::decode($encoded);
    }

    /**
     * Formats a 16-byte AAGUID as a UUID string
     *
     * An AAGUID is just 16 bytes and does not necessarily follow the RFC 9562
     * variant/version bits (e.g., Google Password Manager), so it is not
     * validated as a UUID.
     */
    public static function binaryToUuidString(string $binary): string
    {
        if (strlen($binary) !== 16) {
            throw new InvalidArgumentException('AAGUID must be exactly 16 bytes');
        }

        $hex = bin2hex($binary);
        return implode('-', [
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        ]);
    }

    /**
     * Filters the client-reported transports (getTransports()) down to the known values
     *
     * @return list<string>
     */
    public static function normalizeTransports(mixed $transports): array
    {
        if (!is_array($transports)) {
            return [];
        }

        return array_values(array_filter(
            $transports,
            static fn ($v): bool => is_string($v) && in_array($v, self::ALLOWED_TRANSPORTS, true),
        ));
    }

    /**
     * @param list<string> $credentialIds
     * @return list<PublicKeyCredentialDescriptor>
     */
    private static function descriptors(array $credentialIds): array
    {
        return array_map(
            static fn (string $id): PublicKeyCredentialDescriptor => PublicKeyCredentialDescriptor::create(
                PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                $id,
            ),
            $credentialIds,
        );
    }

    private static function algorithmManager(): Manager
    {
        $manager = Manager::create();
        foreach (CoseAlgorithm::supported() as $alg) {
            $manager->add($alg->createImplementation());
        }
        return $manager;
    }

    /**
     * Returns the attestation formats this server accepts, none of them verified
     *
     * stat.ink trusts no attestation: it asks for one ("direct") only to learn the
     * AAGUID that names the passkey. Verifying the statement could only refuse an
     * authenticator for its certificate (e.g., packed asks for a given OU, and tpm
     * checks the validity period against the clock of this server), which
     * lbuchs/webauthn did not do, so every format is taken as "none".
     */
    public static function attestationStatementSupportManager(): AttestationStatementSupportManager
    {
        return AttestationStatementSupportManager::create([
            new NoneAttestationStatementSupport(),
            ...array_map(
                static fn (string $format): UntrustedAttestationStatementSupport => new UntrustedAttestationStatementSupport(
                    $format,
                ),
                self::UNTRUSTED_ATTESTATION_FORMATS,
            ),
        ]);
    }

    private static function ceremonyStepManagerFactory(string $rpId): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory();
        $factory->setAlgorithmManager(self::algorithmManager());
        $factory->setAttestationStatementSupportManager(self::attestationStatementSupportManager());
        $factory->setAllowedOrigins(self::allowedOrigins(
            $rpId,
            TypeHelper::stringOrNull(Yii::$app->request->hostInfo ?? null),
        ));
        return $factory;
    }

    private static function serializer(): Serializer
    {
        $serializer = new WebauthnSerializerFactory(self::attestationStatementSupportManager())->create();
        return $serializer instanceof Serializer
            ? $serializer
            : throw new InvalidArgumentException('Unexpected serializer');
    }
}
