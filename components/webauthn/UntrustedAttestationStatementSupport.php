<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\webauthn;

use Override;
use Webauthn\AttestationStatement\AttestationStatement;
use Webauthn\AttestationStatement\AttestationStatementSupport;
use Webauthn\AuthenticatorData;
use Webauthn\Exception\AttestationStatementLoadingException;
use Webauthn\TrustPath\EmptyTrustPath;

use function is_array;

/**
 * Accepts an attestation format without verifying it, as if it were "none"
 *
 * stat.ink does not trust any attestation: no trust anchor is checked, and the
 * attestation only carries the AAGUID that names the passkey. Any format is
 * therefore as good as "none", and verifying it (or not knowing it, as
 * web-auth/webauthn-lib has dropped android-safetynet in 5.0) could only keep
 * the users of some authenticators from registering.
 */
final readonly class UntrustedAttestationStatementSupport implements AttestationStatementSupport
{
    public function __construct(
        private string $format,
    ) {
    }

    #[Override]
    public function name(): string
    {
        return $this->format;
    }

    /**
     * @param array<string, mixed> $attestation
     */
    #[Override]
    public function load(array $attestation): AttestationStatement
    {
        $statement = $attestation['attStmt'] ?? null;
        if (($attestation['fmt'] ?? null) !== $this->format || !is_array($statement)) {
            throw AttestationStatementLoadingException::create($attestation);
        }

        /** @var array<string, mixed> $statement */
        return AttestationStatement::createNone($this->format, $statement, EmptyTrustPath::create());
    }

    #[Override]
    public function isValid(
        string $clientDataJSONHash,
        AttestationStatement $attestationStatement,
        AuthenticatorData $authenticatorData,
    ): bool {
        return true;
    }
}
