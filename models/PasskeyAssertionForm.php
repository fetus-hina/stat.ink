<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use InvalidArgumentException;
use NoDiscard;
use Override;
use Symfony\Component\Uid\Uuid;
use Throwable;
use Webauthn\CredentialRecord;
use Webauthn\Exception\WebauthnException;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\TrustPath\EmptyTrustPath;
use Yii;
use app\components\helpers\WebAuthnHelper;
use app\components\helpers\db\Now;
use app\enums\CoseAlgorithm;
use yii\base\Model;
use yii\web\Request;

use function is_string;
use function sprintf;

/**
 * Validates and verifies a WebAuthn assertion (navigator.credentials.get())
 */
final class PasskeyAssertionForm extends Model
{
    public const string SCENARIO_LOGIN = 'login';
    public const string SCENARIO_REAUTH = 'reauth';

    // Upper bounds for the base64url-encoded payloads (~= ceil(n * 4 / 3)):
    //   - credential id: at most 1023 raw bytes (WebAuthn spec)
    //   - user handle: we generate 64 raw bytes
    //   - client data: tiny JSON object
    //   - authenticator data: at most a few hundred bytes
    //   - signature: at most 4,627 bytes (ML-DSA-87)
    private const int MAX_CREDENTIAL_ID_LEN = 1400;
    private const int MAX_USER_HANDLE_LEN = 128;
    private const int MAX_CLIENT_DATA_LEN = 4096;
    private const int MAX_AUTHENTICATOR_DATA_LEN = 2048;
    private const int MAX_SIGNATURE_LEN = 8192;

    private const string BASE64URL_PATTERN = '/\A[A-Za-z0-9_-]+\z/';

    public string $credential_id = '';
    public string $client_data_json = '';
    public string $authenticator_data = '';
    public string $signature = '';
    public string $user_handle = '';

    /**
     * Machine-readable reason of the last verify() failure
     */
    public ?string $errorCode = null;

    public static function fromRequest(Request $request, string $scenario): self
    {
        $form = new self(['scenario' => $scenario]);
        foreach ($form->activeAttributes() as $attr) {
            $value = $request->post($attr);
            Yii::configure($form, [$attr => is_string($value) ? $value : '']);
        }
        return $form;
    }

    #[Override]
    public function scenarios(): array
    {
        $common = ['credential_id', 'client_data_json', 'authenticator_data', 'signature'];
        return [
            self::SCENARIO_LOGIN => [...$common, 'user_handle'],
            self::SCENARIO_REAUTH => $common,
        ];
    }

    #[Override]
    public function rules(): array
    {
        $all = ['credential_id', 'client_data_json', 'authenticator_data', 'signature', 'user_handle'];
        return [
            [$all, 'required'],
            [['credential_id'], 'string', 'max' => self::MAX_CREDENTIAL_ID_LEN],
            [['user_handle'], 'string', 'max' => self::MAX_USER_HANDLE_LEN],
            [['client_data_json'], 'string', 'max' => self::MAX_CLIENT_DATA_LEN],
            [['authenticator_data'], 'string', 'max' => self::MAX_AUTHENTICATOR_DATA_LEN],
            [['signature'], 'string', 'max' => self::MAX_SIGNATURE_LEN],
            [$all, 'match', 'pattern' => self::BASE64URL_PATTERN],
        ];
    }

    /**
     * Verifies the assertion against the passkey, and records its use
     *
     * The options must be built the same way as those sent to the browser.
     * On failure, $errorCode is set. The details are logged, not exposed to the client.
     *
     * @param string $userHandle the base64url user handle of the owner of the passkey
     */
    #[NoDiscard('the result is the outcome of the check')]
    public function verify(
        UserPasskey $passkey,
        string $userHandle,
        PublicKeyCredentialRequestOptions $options,
    ): bool {
        $this->errorCode = null;

        // e.g., an ML-DSA passkey after the server lost its OpenSSL 3.5, or an RSA
        // key too short to be trusted, registered with lbuchs/webauthn
        $algorithm = CoseAlgorithm::tryFrom($passkey->algorithm_id);
        if ($algorithm === null || !$algorithm->canVerify($passkey->key_bits)) {
            Yii::error(
                sprintf(
                    'Passkey #%d uses the algorithm %d (%s bits), which this server cannot verify',
                    $passkey->id,
                    $passkey->algorithm_id,
                    $passkey->key_bits ?? '-',
                ),
                __METHOD__,
            );
            return $this->fail('unsupported_algorithm');
        }

        try {
            $response = WebAuthnHelper::loadAssertionResponse(
                $this->client_data_json,
                $this->authenticator_data,
                $this->signature,
                $this->user_handle !== '' ? $this->user_handle : null,
            );
            // The owner is known by now: for the login, from the user handle the
            // response carries (checked again here); for the reauth, from the session
            $rawUserHandle = WebAuthnHelper::base64UrlDecode($userHandle);
            $credential = WebAuthnHelper::assertionValidator((string)$options->rpId)->check(
                self::toCredentialRecord($passkey, $rawUserHandle),
                $response,
                $options,
                (string)$options->rpId,
                $rawUserHandle,
            );
        } catch (WebauthnException | InvalidArgumentException $e) {
            Yii::warning($e->getMessage(), __METHOD__);
            return $this->fail('verification_failed');
        } catch (Throwable $e) {
            Yii::error($e, __METHOD__);
            return $this->fail('exception');
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $passkey->sign_count = $credential->counter;
            $passkey->backup_state = (bool)$credential->backupStatus;
            $passkey->last_used_at = new Now();
            if (!$passkey->save()) {
                $transaction->rollBack();
                return $this->fail('save_failed');
            }
            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();
            Yii::error($e, __METHOD__);
            return $this->fail('exception');
        }

        return true;
    }

    /**
     * @param string $userHandle the raw (binary) user handle
     */
    private static function toCredentialRecord(UserPasskey $passkey, string $userHandle): CredentialRecord
    {
        return CredentialRecord::create(
            publicKeyCredentialId: WebAuthnHelper::base64UrlDecode($passkey->credential_id),
            type: PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
            transports: [],
            attestationType: 'none',
            trustPath: EmptyTrustPath::create(),
            aaguid: Uuid::fromString($passkey->aaguid),
            credentialPublicKey: WebAuthnHelper::base64UrlDecode($passkey->cose_key),
            userHandle: $userHandle,
            counter: (int)$passkey->sign_count,
            // Not compared with the assertion: the flag decides nothing here, and a
            // passkey must not be locked out by an authenticator that changes it
            backupEligible: null,
            backupStatus: (bool)$passkey->backup_state,
        );
    }

    private function fail(string $code): bool
    {
        $this->errorCode = $code;
        return false;
    }
}
