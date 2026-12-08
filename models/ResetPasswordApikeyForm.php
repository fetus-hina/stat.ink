<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use RuntimeException;
use Throwable;
use Yii;
use app\components\helpers\AppParams;
use app\components\helpers\TypeHelper;
use app\components\helpers\UserNotifier;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\helpers\ArrayHelper;
use yii\httpclient\Client;
use yii\httpclient\CurlTransport;

use function is_string;

final class ResetPasswordApikeyForm extends Model
{
    // The values come from the request as they are, so an array can come; the rules reject it
    public mixed $screen_name = null;
    public mixed $api_key = null;
    public mixed $password = null;
    public mixed $password_repeat = null;
    public mixed $cf_turnstile_response = null;

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name', 'api_key', 'password', 'password_repeat'], 'required'],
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

            [['api_key'], 'string', 'length' => 43],
            [['api_key'], 'match', 'pattern' => '/^[a-zA-Z0-9_-]{43}$/'],
            [['api_key'], 'validateApiKey'],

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
            'api_key' => Yii::t('app', 'API Token'),
            'password' => Yii::t('app-user', 'New Password'),
            'password_repeat' => Yii::t('app-user', 'New Password (again)'),
        ];
    }

    public function validateApiKey(string $attribute, mixed $params): void
    {
        if ($this->hasErrors()) {
            return;
        }

        $user = $this->getUser();
        if (
            $user === null ||
            $user->api_key !== $this->api_key
        ) {
            $this->addError(
                $attribute,
                Yii::t('app-user', 'Invalid {0} or {1}.', [
                    $this->getAttributeLabel('screen_name'),
                    $this->getAttributeLabel('api_key'),
                ]),
            );
        }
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
        if ($this->hasErrors()) {
            return false;
        }

        if (($user = $this->getUser()) === null) {
            return false;
        }

        try {
            Yii::$app->db->transaction(function () use ($user): void {
                $user->apikey_password_reset = false;
                if (!$user->changePassword(TypeHelper::string($this->password))) {
                    throw new RuntimeException('Failed to change password');
                }
            });
            return true;
        } catch (Throwable $e) {
            Yii::error($e, __METHOD__);
            $this->addError('password', 'Could not update password.');
            return false;
        }
    }

    private User|false|null $user = false;

    private function getUser(): ?User
    {
        if ($this->user === false) {
            // Users who have disabled their password can only recover it with
            // a recovery key. API keys are often stored in plain text by
            // clients, so they are not trusted enough to re-enable a password.
            $this->user = User::find()
                ->andWhere([
                    '{{user}}.[[screen_name]]' => TypeHelper::stringOrEmpty($this->screen_name),
                    '{{user}}.[[apikey_password_reset]]' => true,
                ])
                ->andWhere(['not', ['{{user}}.[[password]]' => null]])
                ->limit(1)
                ->one();
        }

        return $this->user;
    }

    public function sendEmail(): void
    {
        $user = $this->getUser();
        if ($user !== null) {
            UserNotifier::passwordChanged($user);
        }
    }
}
