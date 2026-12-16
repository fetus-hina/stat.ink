<?php

declare(strict_types=1);

namespace tests\webauthn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Webauthn\AttestationStatement\AttestationStatement;
use Webauthn\AuthenticatorData;
use Webauthn\Exception\AttestationStatementLoadingException;
use Webauthn\TrustPath\EmptyTrustPath;
use app\components\webauthn\UntrustedAttestationStatementSupport;

use function str_repeat;

/**
 * Tests the support of an attestation format that is accepted without being verified
 */
final class UntrustedAttestationStatementSupportTest extends Unit
{
    public function testNameIsTheFormat(): void
    {
        $this->assertSame(
            'android-safetynet',
            new UntrustedAttestationStatementSupport('android-safetynet')->name(),
        );
    }

    public function testLoadTreatsTheStatementAsNone(): void
    {
        $statement = new UntrustedAttestationStatementSupport('android-safetynet')->load([
            'fmt' => 'android-safetynet',
            'attStmt' => [
                'ver' => '1',
                'response' => 'opaque',
            ],
        ]);

        $this->assertSame('android-safetynet', $statement->fmt);
        $this->assertSame(AttestationStatement::TYPE_NONE, $statement->type);
        $this->assertInstanceOf(EmptyTrustPath::class, $statement->trustPath);
    }

    /**
     * @param array<string, mixed> $attestation
     */
    #[DataProvider('invalidAttestationProvider')]
    public function testLoadRejectsInvalidAttestation(array $attestation): void
    {
        $this->expectException(AttestationStatementLoadingException::class);
        new UntrustedAttestationStatementSupport('android-safetynet')->load($attestation);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidAttestationProvider(): array
    {
        return [
            'another format' => [
                [
                    'fmt' => 'packed',
                    'attStmt' => [],
                ],
            ],
            'no format' => [['attStmt' => []]],
            'statement is not a map' => [
                [
                    'fmt' => 'android-safetynet',
                    'attStmt' => 'x',
                ],
            ],
        ];
    }

    public function testIsValidAcceptsAnyStatement(): void
    {
        $support = new UntrustedAttestationStatementSupport('android-safetynet');
        $statement = $support->load([
            'fmt' => 'android-safetynet',
            'attStmt' => [
                'ver' => '1',
                'response' => 'opaque',
            ],
        ]);

        $this->assertTrue($support->isValid(
            str_repeat("\0", 32),
            $statement,
            AuthenticatorData::create(str_repeat("\0", 37), str_repeat("\0", 32), "\x05", 0),
        ));
    }
}
