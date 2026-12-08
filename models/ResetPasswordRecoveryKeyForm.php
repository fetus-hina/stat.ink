<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use DateTime;
use Override;
use RuntimeException;
use Throwable;
use Yii;
use app\components\helpers\AppParams;
use app\components\helpers\DateTimeHelper;
use app\components\helpers\Password;
use app\components\helpers\TypeHelper;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\httpclient\Client;
use yii\httpclient\CurlTransport;

use function date;
use function is_string;
use function preg_match;
use function strtolower;

final class ResetPasswordRecoveryKeyForm extends Model
{
    public const string RECOVERY_KEY_PATTERN =
        '/^([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})\.([A-Za-z0-9_-]{43})$/';

    // The values come from the request as they are, so an array can come; the rules reject it
    public mixed $screen_name = null;
    public mixed $recovery_key = null;
    public mixed $password = null;
    public mixed $password_repeat = null;
    public mixed $cf_turnstile_response = null;

    private ?UserPasswordRecoveryKey $foundKey = null;

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name', 'recovery_key', 'password', 'password_repeat'], 'required'],
            [['cf_turnstile_response'], 'required',
                'enableClientValidation' => false,
            ],
            [['screen_name'], 'string', 'max' => 15],
            [['screen_name'], 'match',
                'pattern' => '/^[a-zA-Z0-9_]{1,15}$/',
                'message' => Yii::t(
                    'app-user',
                    '{attribute} must be at most 15 alphanumeric or underscore characters.',
                ),
            ],

            [['cf_turnstile_response'], 'string'],
            [['cf_turnstile_response'], 'validateTurnstile'],

            [['recovery_key'], 'string'],
            [['recovery_key'], 'match', 'pattern' => self::RECOVERY_KEY_PATTERN],
            [['recovery_key'], 'validateRecoveryKey'],

            [['password'], 'string', 'min' => 10],
            [['password_repeat'], 'compare', 'compareAttribute' => 'password',
                // CompareValidator converts the values to strings, which an array cannot be
                'when' => fn (): bool => is_string($this->password),
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'screen_name' => Yii::t('app-user', 'Screen Name (Login Name)'),
            'recovery_key' => Yii::t('app-recovery-key', 'Recovery Key'),
            'password' => Yii::t('app-user', 'New Password'),
            'password_repeat' => Yii::t('app-user', 'New Password (again)'),
        ];
    }

    public function validateRecoveryKey(string $attribute, mixed $params): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        if (preg_match(self::RECOVERY_KEY_PATTERN, TypeHelper::stringOrEmpty($this->recovery_key), $m) !== 1) {
            $this->addInvalidError($attribute);
            return;
        }

        $publicId = strtolower($m[1]);
        $secret = $m[2];

        $key = UserPasswordRecoveryKey::find()
            ->andWhere([
                'public_id' => $publicId,
                'used_at' => null,
                'revoked_at' => null,
            ])
            ->limit(1)
            ->one();

        $isValid = false;
        if ($key !== null && $key->user->screen_name === TypeHelper::stringOrEmpty($this->screen_name)) {
            $isValid = Password::verify($secret, $key->secret_hash);
        } else {
            // Mitigate timing attacks by always running the slow verify
            (void)Password::verify($secret, Password::dummyHash());
        }

        if (!$isValid) {
            $this->addInvalidError($attribute);
            return;
        }

        $this->foundKey = $key;
    }

    public function validateTurnstile(string $attribute, mixed $params): void
    {
        if ($this->hasErrors()) {
            return;
        }

        $turnstile = AppParams::cloudflareTurnstile()
            ?? throw new InvalidConfigException('Cloudflare Turnstile is not configured.');
        $cfData = [
            'secret' => $turnstile->secretKey,
            'response' => $this->cf_turnstile_response,
        ];

        // The header is there only when the request comes through Cloudflare; the remote IP is optional
        $remoteIp = TypeHelper::stringOrNull(Yii::$app->request->headers->get('CF-Connecting-IP'));
        if ($remoteIp !== null) {
            $cfData['remoteip'] = $remoteIp;
        }

        try {
            $client = Yii::createObject(Client::class);
            $client->setTransport(CurlTransport::class);
            $response = $client->createRequest()
                ->setMethod('POST')
                ->setUrl('https://challenges.cloudflare.com/turnstile/v0/siteverify')
                ->setData($cfData)
                ->send();
            if ($response->isOk) {
                $isSuccess = ArrayHelper::getValue(TypeHelper::array($response->data), 'success');
                if ($isSuccess === true) {
                    return;
                }
            }
        } catch (Throwable $e) {
            Yii::error($e, __METHOD__);
        }

        $this->addError(
            $attribute,
            Yii::t('app-user', 'Failed to validate CAPTCHA.'),
        );
    }

    public function updatePassword(): bool
    {
        if ($this->hasErrors() || $this->foundKey === null) {
            return false;
        }

        $key = $this->foundKey;
        $user = $key->user;

        try {
            Yii::$app->db->transaction(function () use ($key, $user): void {
                $req = Yii::$app->request;
                $now = date(
                    DateTime::ATOM,
                    DateTimeHelper::requestTime(),
                );

                $key->used_at = $now;
                $key->used_ip = $req->userIP;
                if (!$key->save()) {
                    throw new RuntimeException('Failed to mark recovery key as used');
                }

                if (!$user->changePassword(TypeHelper::string($this->password))) {
                    throw new RuntimeException('Failed to change password');
                }
            });
        } catch (Throwable $e) {
            Yii::error($e, __METHOD__);
            $this->addError('password', 'Could not update password.');
            return false;
        }

        return true;
    }

    private function addInvalidError(string $attribute): void
    {
        $this->addError(
            $attribute,
            Yii::t('app-user', 'Invalid {0} or {1}.', [
                $this->getAttributeLabel('screen_name'),
                $this->getAttributeLabel('recovery_key'),
            ]),
        );
    }
}
