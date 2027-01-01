<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use NoDiscard;
use Override;
use Throwable;
use Webauthn\CredentialRecord;
use Webauthn\Exception\WebauthnException;
use Webauthn\PublicKeyCredentialCreationOptions;
use Yii;
use app\components\helpers\PasskeyNickname;
use app\components\helpers\PasskeyPublicKey;
use app\components\helpers\WebAuthnHelper;
use app\enums\CoseAlgorithm;
use yii\base\Model;
use yii\db\ArrayExpression;
use yii\web\Request;

use function is_string;
use function trim;

/**
 * Validates and verifies a WebAuthn attestation (navigator.credentials.create())
 */
final class PasskeyAttestationForm extends Model
{
    // Rough upper bounds for the base64url-encoded payload:
    //   - clientDataJSON is a tiny JSON object (a few hundred bytes)
    //   - attestationObject depends on the algorithm and the attestation format: an ML-DSA-87
    //     public key is 2,592 bytes and its signature 4,627 bytes, and a packed attestation
    //     may add a certificate chain of such keys and signatures
    private const int MAX_CLIENT_DATA_LEN = 4096;
    private const int MAX_ATTESTATION_OBJECT_LEN = 65536;

    private const string BASE64URL_PATTERN = '/\A[A-Za-z0-9_-]+\z/';

    public string $client_data_json = '';
    public string $attestation_object = '';
    public string $nickname = '';

    /**
     * @var list<string>
     */
    public array $transports = [];

    /**
     * Machine-readable reason of the last verify() failure
     */
    public ?string $errorCode = null;

    private ?CredentialRecord $credential = null;
    private ?CoseAlgorithm $algorithm = null;
    private ?int $keyBits = null;
    private string $attestationFormat = '';

    public static function fromRequest(Request $request): self
    {
        $form = new self();
        foreach (['client_data_json', 'attestation_object', 'nickname'] as $attr) {
            $value = $request->post($attr);
            $form->$attr = is_string($value) ? trim($value) : '';
        }
        $form->transports = WebAuthnHelper::normalizeTransports($request->post('transports'));
        return $form;
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['client_data_json', 'attestation_object'], 'required'],
            [['nickname'], 'string', 'max' => PasskeyNickname::MAX_NICKNAME_LENGTH],
            [['client_data_json'], 'string', 'max' => self::MAX_CLIENT_DATA_LEN],
            [['attestation_object'], 'string', 'max' => self::MAX_ATTESTATION_OBJECT_LEN],
            [['client_data_json', 'attestation_object'], 'match',
                'pattern' => self::BASE64URL_PATTERN,
            ],
        ];
    }

    /**
     * Verifies the attestation against the options of the registration
     *
     * The options must be built the same way as those sent to the browser.
     * On failure, $errorCode is set. The details are logged, not exposed to the client.
     */
    #[NoDiscard('the result is the outcome of the check')]
    public function verify(PublicKeyCredentialCreationOptions $options): bool
    {
        $this->errorCode = null;
        $this->credential = null;
        $this->algorithm = null;
        $this->keyBits = null;
        $this->attestationFormat = '';

        try {
            $response = WebAuthnHelper::loadAttestationResponse(
                $this->client_data_json,
                $this->attestation_object,
            );
            $this->credential = WebAuthnHelper::attestationValidator((string)$options->rp->id)->check(
                $response,
                $options,
                (string)$options->rp->id,
            );
            // A "none" attestation is not signed, so nothing has checked the key yet
            $keyInfo = PasskeyPublicKey::inspect($this->credential->credentialPublicKey);
            $this->algorithm = $keyInfo->algorithm;
            $this->keyBits = $keyInfo->keyBits;
            $this->attestationFormat = $response->attestationObject->attStmt->fmt;
        } catch (WebauthnException | InvalidArgumentException $e) {
            Yii::warning($e->getMessage(), __METHOD__);
            $this->errorCode = 'verification_failed';
            return false;
        } catch (Throwable $e) {
            Yii::error($e, __METHOD__);
            $this->errorCode = 'exception';
            return false;
        }

        return true;
    }

    /**
     * Builds an unsaved UserPasskey from the verified attestation
     */
    public function buildPasskey(int $userId): UserPasskey
    {
        $credential = $this->credential;
        $algorithm = $this->algorithm;
        if ($credential === null || $algorithm === null) {
            throw new LogicException('The attestation has not been verified yet');
        }

        $aaguid = WebAuthnHelper::binaryToUuidString($credential->aaguid->toBinary());
        $now = new DateTimeImmutable();

        return Yii::createObject([
            'class' => UserPasskey::class,
            'user_id' => $userId,
            'credential_id' => WebAuthnHelper::base64UrlEncode($credential->publicKeyCredentialId),
            'public_key' => PasskeyPublicKey::toPem($credential->credentialPublicKey),
            'cose_key' => WebAuthnHelper::base64UrlEncode($credential->credentialPublicKey),
            'algorithm_id' => $algorithm->value,
            'key_bits' => $this->keyBits,
            'sign_count' => $credential->counter,
            'aaguid' => $aaguid,
            'attestation_format' => $this->attestationFormat,
            'transports' => new ArrayExpression($this->transports, 'text', 1),
            'backup_eligible' => (bool)$credential->backupEligible,
            'backup_state' => (bool)$credential->backupStatus,
            'nickname' => $this->nickname !== ''
                ? $this->nickname
                : $this->buildDefaultNickname($aaguid, $now),
        ]);
    }

    private function buildDefaultNickname(string $aaguid, DateTimeImmutable $now): string
    {
        $aaguidName = null;
        if (PasskeyNickname::isKnownAaguid($aaguid)) {
            $row = PasskeyAaguid::find()
                ->select(['name'])
                ->where(['aaguid' => $aaguid])
                ->scalar();
            if (is_string($row)) {
                $aaguidName = $row;
            }
        }

        return PasskeyNickname::buildDefault(
            $aaguid,
            $aaguidName,
            $now,
            Yii::t('app-passkey', 'Passkey ({date})'),
        );
    }
}
