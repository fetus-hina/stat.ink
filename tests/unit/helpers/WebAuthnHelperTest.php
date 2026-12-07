<?php

declare(strict_types=1);

namespace tests\helpers;

use Codeception\Test\Unit;
use InvalidArgumentException;
use Webauthn\AttestationStatement\AttestationStatement;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use app\components\helpers\WebAuthnHelper;
use app\enums\CoseAlgorithm;

use function array_map;
use function hex2bin;
use function json_encode;
use function str_repeat;

use const JSON_THROW_ON_ERROR;

final class WebAuthnHelperTest extends Unit
{
    /**
     * @dataProvider binaryToUuidStringProvider
     */
    public function testBinaryToUuidString(string $expected, string $hex): void
    {
        $this->assertSame(
            $expected,
            WebAuthnHelper::binaryToUuidString((string)hex2bin($hex)),
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function binaryToUuidStringProvider(): array
    {
        return [
            // Authenticators without attestation (e.g., "none" format) report the nil AAGUID
            'nil' => [
                '00000000-0000-0000-0000-000000000000',
                '00000000000000000000000000000000',
            ],
            // Google Password Manager
            'regular' => [
                'ea9b8d66-4d01-1d21-3ce4-b6b48cb575d4',
                'EA9B8D664D011D213CE4B6B48CB575D4',
            ],
            // An AAGUID is just 16 bytes and need not follow the RFC 9562 variant/version bits
            'non-rfc variant' => [
                'ffffffff-ffff-ffff-ffff-ffffffffffff',
                'ffffffffffffffffffffffffffffffff',
            ],
        ];
    }

    /**
     * @dataProvider invalidLengthProvider
     */
    public function testBinaryToUuidStringRejectsInvalidLength(string $binary): void
    {
        $this->expectException(InvalidArgumentException::class);
        WebAuthnHelper::binaryToUuidString($binary);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidLengthProvider(): array
    {
        return [
            'empty' => [''],
            '15 bytes' => [str_repeat("\0", 15)],
            '17 bytes' => [str_repeat("\0", 17)],
        ];
    }

    public function testNormalizeTransportsKeepsKnownValues(): void
    {
        $this->assertSame(
            ['usb', 'nfc', 'ble', 'internal', 'hybrid', 'smart-card'],
            WebAuthnHelper::normalizeTransports(['usb', 'nfc', 'ble', 'internal', 'hybrid', 'smart-card']),
        );
    }

    public function testNormalizeTransportsDropsUnknownValues(): void
    {
        $this->assertSame(
            ['usb', 'internal'],
            WebAuthnHelper::normalizeTransports(['usb', 'carrier-pigeon', 'USB', 1, null, ['nfc'], 'internal']),
        );
    }

    public function testNormalizeTransportsReindexes(): void
    {
        $this->assertSame(
            ['hybrid'],
            WebAuthnHelper::normalizeTransports([3 => 'bogus', 'key' => 'hybrid']),
        );
    }

    /**
     * @dataProvider nonArrayProvider
     */
    public function testNormalizeTransportsReturnsEmptyForNonArray(mixed $value): void
    {
        $this->assertSame([], WebAuthnHelper::normalizeTransports($value));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function nonArrayProvider(): array
    {
        return [
            'null' => [null],
            'string' => ['usb'],
            'int' => [1],
            'empty array' => [[]],
        ];
    }

    public function testCreationOptionsOffersTheSupportedAlgorithmsInTheOrderOfPreference(): void
    {
        $this->assertSame(
            array_map(static fn (CoseAlgorithm $alg): int => $alg->value, CoseAlgorithm::supported()),
            array_map(
                static fn (PublicKeyCredentialParameters $param): int => $param->alg,
                self::createCreationOptions()->pubKeyCredParams,
            ),
        );
    }

    public function testCreationOptionsRequireADiscoverableCredentialWithUserVerification(): void
    {
        $options = self::createCreationOptions();
        $this->assertSame(
            AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
            $options->authenticatorSelection?->residentKey,
        );
        $this->assertSame(
            AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            $options->authenticatorSelection?->userVerification,
        );
        $this->assertSame(PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_DIRECT, $options->attestation);
    }

    public function testCreationOptionsCarryTheRequest(): void
    {
        $options = self::createCreationOptions();
        $this->assertSame('example.com', $options->rp->id);
        $this->assertSame("\x01\x02\x03", $options->challenge);
        $this->assertSame("\xff\xfe", $options->user->id);
        $this->assertSame('alice', $options->user->name);
        $this->assertSame('Alice', $options->user->displayName);
        $this->assertSame(
            ["\xaa", "\xbb"],
            array_map(
                static fn (PublicKeyCredentialDescriptor $desc): string => $desc->id,
                $options->excludeCredentials,
            ),
        );
    }

    public function testRequestOptionsCarryTheRequest(): void
    {
        $options = WebAuthnHelper::requestOptions(
            rpId: 'example.com',
            challenge: "\x01\x02\x03",
            allowCredentialIds: ["\xaa"],
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
        );
        $this->assertSame('example.com', $options->rpId);
        $this->assertSame("\x01\x02\x03", $options->challenge);
        $this->assertSame(AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED, $options->userVerification);
        $this->assertSame(
            ["\xaa"],
            array_map(
                static fn (PublicKeyCredentialDescriptor $desc): string => $desc->id,
                $options->allowCredentials,
            ),
        );
    }

    public function testToJsonWrapsTheOptionsAndEncodesTheBinaryAsBase64Url(): void
    {
        $json = WebAuthnHelper::toJson(self::createCreationOptions());
        $this->assertSame(
            [
                // The RP ID stands for the name
                'rp' => [
                    'id' => 'example.com',
                    'name' => 'example.com',
                ],
                'challenge' => 'AQID',
                'user' => [
                    'id' => '__4',
                    'name' => 'alice',
                    'displayName' => 'Alice',
                ],
                'excludeCredentials' => [
                    [
                        'type' => 'public-key',
                        'id' => 'qg',
                    ],
                    [
                        'type' => 'public-key',
                        'id' => 'uw',
                    ],
                ],
            ],
            [
                'rp' => $json['publicKey']['rp'] ?? null,
                'challenge' => $json['publicKey']['challenge'] ?? null,
                'user' => $json['publicKey']['user'] ?? null,
                'excludeCredentials' => $json['publicKey']['excludeCredentials'] ?? null,
            ],
        );
        // Ready for the JSON response as it is
        $this->assertJson(json_encode($json, JSON_THROW_ON_ERROR));
    }

    /**
     * @dataProvider malformedAttestationProvider
     */
    public function testLoadAttestationResponseRejectsMalformedData(string $clientDataJson, string $attestationObject): void
    {
        $this->expectException(InvalidArgumentException::class);
        WebAuthnHelper::loadAttestationResponse($clientDataJson, $attestationObject);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function malformedAttestationProvider(): array
    {
        return [
            'empty' => ['', ''],
            'not JSON' => ['AAAA', 'oA'],
            // {"type":"webauthn.create"} with an attestation object that is not CBOR
            'not CBOR' => ['eyJ0eXBlIjoid2ViYXV0aG4uY3JlYXRlIn0', '_w'],
        ];
    }

    /**
     * @dataProvider malformedAssertionProvider
     */
    public function testLoadAssertionResponseRejectsMalformedData(
        string $clientDataJson,
        string $authenticatorData,
        string $signature,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        WebAuthnHelper::loadAssertionResponse($clientDataJson, $authenticatorData, $signature, null);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function malformedAssertionProvider(): array
    {
        return [
            'empty' => ['', '', ''],
            // {"type":"webauthn.get"} with an authenticator data shorter than 37 bytes
            'short authenticator data' => ['eyJ0eXBlIjoid2ViYXV0aG4uZ2V0In0', 'AAAA', 'AAAA'],
        ];
    }

    /**
     * @param list<string> $expected
     * @dataProvider allowedOriginsProvider
     */
    public function testAllowedOrigins(array $expected, string $rpId, ?string $hostInfo): void
    {
        $this->assertSame($expected, WebAuthnHelper::allowedOrigins($rpId, $hostInfo));
    }

    /**
     * @return array<string, array{list<string>, string, string|null}>
     */
    public static function allowedOriginsProvider(): array
    {
        return [
            'production' => [['https://stat.ink'], 'stat.ink', 'https://stat.ink'],
            'production, no host info' => [['https://stat.ink'], 'stat.ink', null],
            // An https origin on another port is allowed when its host is the RP ID
            'https with a port' => [['https://stat.ink', 'https://stat.ink:8443'], 'stat.ink', 'https://stat.ink:8443'],
            // http is allowed only for localhost (development)
            'http' => [['https://stat.ink'], 'stat.ink', 'http://stat.ink'],
            // PHP sees http when TLS ends at a proxy: the browser is on https, with the port
            'http with a port' => [['https://stat.ink', 'https://stat.ink:8443'], 'stat.ink', 'http://stat.ink:8443'],
            'localhost' => [['https://localhost', 'http://localhost:8080'], 'localhost', 'http://localhost:8080'],
            'localhost, no host info' => [['https://localhost'], 'localhost', null],
            // The host info of another host is never taken
            'another host' => [['https://stat.ink'], 'stat.ink', 'https://example.com'],
            'localhost, another host' => [['https://localhost'], 'localhost', 'http://example.com'],
            'not a URL' => [['https://stat.ink'], 'stat.ink', 'stat.ink'],
            // The origins are compared as the browser serializes them (WHATWG URL)
            'the default port' => [['https://stat.ink'], 'stat.ink', 'https://stat.ink:443'],
            'http with its default port' => [['https://stat.ink'], 'stat.ink', 'http://stat.ink:80'],
            'a host in upper case' => [['https://stat.ink', 'https://stat.ink:8443'], 'stat.ink', 'https://Stat.ink:8443'],
        ];
    }

    /**
     * @dataProvider rpIdProvider
     */
    public function testRpIdOf(string $expected, ?string $hostName): void
    {
        $this->assertSame($expected, WebAuthnHelper::rpIdOf($hostName));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function rpIdProvider(): array
    {
        return [
            'the host' => ['stat.ink', 'stat.ink'],
            // The browsers compare the RP ID with the origin in lower case
            'a host in upper case' => ['stat.ink', 'Stat.INK'],
            'no host' => ['stat.ink', null],
            'an empty host' => ['stat.ink', ''],
        ];
    }

    /**
     * @dataProvider userDisplayNameProvider
     */
    public function testUserDisplayName(string $expected, string $screenName, string $name): void
    {
        $this->assertSame($expected, WebAuthnHelper::userDisplayName($screenName, $name));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function userDisplayNameProvider(): array
    {
        return [
            'the name' => ['Alice', 'alice', 'Alice'],
            'no name' => ['alice', 'alice', ''],
        ];
    }

    public function testLoginRequestOptionsRequireUserVerificationOfAnyPasskey(): void
    {
        $options = WebAuthnHelper::loginRequestOptions('example.com', "\x01\x02\x03");

        $this->assertSame('example.com', $options->rpId);
        $this->assertSame("\x01\x02\x03", $options->challenge);
        // Any discoverable passkey of the site
        $this->assertSame([], $options->allowCredentials);
        $this->assertSame(
            AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            $options->userVerification,
        );
    }

    public function testReauthRequestOptionsRequireUserVerification(): void
    {
        $options = WebAuthnHelper::reauthRequestOptions('example.com', "\x01\x02\x03", ["\xaa", "\xbb"]);

        $this->assertSame('example.com', $options->rpId);
        $this->assertSame("\x01\x02\x03", $options->challenge);
        $this->assertSame(
            ["\xaa", "\xbb"],
            array_map(static fn (PublicKeyCredentialDescriptor $d): string => $d->id, $options->allowCredentials),
        );
        $this->assertSame(
            AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            $options->userVerification,
        );
    }

    private static function createCreationOptions(): PublicKeyCredentialCreationOptions
    {
        return WebAuthnHelper::creationOptions(
            rpId: 'example.com',
            challenge: "\x01\x02\x03",
            userHandle: "\xff\xfe",
            userName: 'alice',
            userDisplayName: 'Alice',
            excludeCredentialIds: ["\xaa", "\xbb"],
        );
    }

    /**
     * No attestation is trusted, so a statement that would not verify (e.g., a certificate
     * without the OU packed asks for) must not keep the authenticator from registering
     *
     * @dataProvider attestationFormatProvider
     */
    public function testEveryAttestationFormatIsAcceptedWithoutVerification(string $format): void
    {
        $manager = WebAuthnHelper::attestationStatementSupportManager();
        $this->assertTrue($manager->has($format));

        $statement = $manager->get($format)->load([
            'fmt' => $format,
            'attStmt' => [
                'alg' => -7,
                'sig' => 'not a signature',
                'x5c' => ['not a certificate'],
            ],
        ]);
        $this->assertSame($format, $statement->fmt);
        $this->assertSame(AttestationStatement::TYPE_NONE, $statement->type);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function attestationFormatProvider(): array
    {
        // https://www.iana.org/assignments/webauthn/webauthn.xhtml#webauthn-attestation-statement-format-ids
        return [
            'packed' => ['packed'],
            'tpm' => ['tpm'],
            'android-key' => ['android-key'],
            'android-safetynet' => ['android-safetynet'],
            'fido-u2f' => ['fido-u2f'],
            'apple' => ['apple'],
            'compound' => ['compound'],
        ];
    }
}
