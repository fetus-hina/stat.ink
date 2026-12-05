<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\web;

use LogicException;
use Override;
use SensitiveParameter;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\User as UserModel;
use yii\helpers\StringHelper;
use yii\web\Cookie;
use yii\web\IdentityInterface;

use function array_merge;
use function implode;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;
use function json_last_error;
use function openssl_cipher_iv_length;
use function openssl_decrypt;
use function openssl_encrypt;
use function sprintf;
use function strlen;
use function substr;
use function time;
use function vsprintf;

use const JSON_ERROR_NONE;
use const JSON_THROW_ON_ERROR;
use const OPENSSL_RAW_DATA;

/**
 * @extends \yii\web\User<UserModel>
 */
final class User extends \yii\web\User
{
    public const int CRYPT_KEY_BITS = 256;
    public const string CRYPT_METHOD = 'aes-256-gcm';
    public const int CRYPT_KEY_SALT_BYTES = 16;

    public ?string $identityFixedKey = null;

    #[Override]
    protected function sendIdentityCookie($identity, $duration): void
    {
        $id = $identity->getId();
        $authKey = $identity->getAuthKey();
        if (!is_string($authKey)) {
            // The cookie would be rejected by decodeIdentityCookieValue() on the next request,
            // so keep the login session-only instead of issuing a broken cookie.
            // The cause has already been logged as an error by the identity class.
            Yii::warning(
                sprintf(
                    "Could not get the auth key for user '%s'; the identity cookie is not sent",
                    (string)$id,
                ),
                __METHOD__,
            );
            return;
        }

        /** @var array{class: class-string<Cookie>} $config */
        $config = array_merge($this->identityCookie, [
            'class' => Cookie::class,
            'value' => $this->createIdentityCookieValue($id, $authKey, $duration),
            'expire' => time() + $duration,
        ]);
        $cookie = Yii::createObject($config);
        Yii::$app->getResponse()->getCookies()->add($cookie);
    }

    /**
     * Same as the parent implementation, except that the auth key is not written to the log
     */
    #[Override]
    protected function renewAuthStatus(): void
    {
        $session = Yii::$app->getSession();
        $id = $session->getHasSessionId() || $session->getIsActive() ? $session->get($this->idParam) : null;

        $identity = null;
        if (is_int($id) || is_string($id)) {
            $class = $this->identityClass;
            $found = $class::findIdentity($id);
            if ($found === null) {
                $this->switchIdentity(null);
            } else {
                $identity = TypeHelper::instanceOf($found, UserModel::class);
            }
        } elseif ($id !== null) {
            // The session has an id of an unexpected type
            $this->switchIdentity(null);
        }

        if ($identity !== null) {
            $authKey = $session->get($this->authKeyParam);
            if ($authKey !== null && (!is_string($authKey) || !$identity->validateAuthKey($authKey))) {
                $identity = null;
                Yii::warning(
                    vsprintf("Invalid session auth key attempted for user '%s' from %s", [
                        (string)$id,
                        Yii::$app->getRequest()->getUserIP() ?? '',
                    ]),
                    __METHOD__,
                );
            }
        }

        $this->setIdentity($identity);

        if ($identity !== null && ($this->authTimeout !== null || $this->absoluteAuthTimeout !== null)) {
            $expire = $this->authTimeout !== null ? $session->get($this->authTimeoutParam) : null;
            $expireAbsolute = $this->absoluteAuthTimeout !== null
                ? $session->get($this->absoluteAuthTimeoutParam)
                : null;
            if ($expire !== null && $expire < time() || $expireAbsolute !== null && $expireAbsolute < time()) {
                $this->logout(false);
            } elseif ($this->authTimeout !== null) {
                $session->set($this->authTimeoutParam, time() + $this->authTimeout);
            }
        }

        if ($this->enableAutoLogin) {
            if ($this->getIsGuest()) {
                $this->loginByCookie();
            } elseif ($this->autoRenewCookie) {
                $this->renewIdentityCookie();
            }
        }
    }

    /**
     * @return array{identity: IdentityInterface, duration: int}|null
     */
    #[Override]
    protected function getIdentityAndDurationFromCookie(): ?array
    {
        $value = Yii::$app->getRequest()
            ->getCookies()
            ->getValue(TypeHelper::string(
                $this->identityCookie['name'] ?? throw new LogicException('The identity cookie has no name'),
            ));
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            $this->removeIdentityCookie();
            return null;
        }

        $data = $this->decodeIdentityCookieValue($value);
        if ($data) {
            $class = $this->identityClass;
            $identity = $class::findIdentity($data['id']);
            if ($identity !== null) {
                if (!$identity->validateAuthKey($data['authKey'])) {
                    Yii::warning(
                        sprintf("Invalid auth key attempted for user '%s'", $data['id']),
                        __METHOD__,
                    );
                } else {
                    return [
                        'identity' => $identity,
                        'duration' => $data['duration'],
                    ];
                }
            }
        }

        $this->removeIdentityCookie();
        return null;
    }

    private function createIdentityCookieValue(
        int|string $id,
        #[SensitiveParameter]
        string $authKey,
        int $duration,
    ): string {
        Yii::beginProfile('createIdentityCookieValue', __METHOD__);

        $security = Yii::$app->security;
        $ivBinary = $security->generateRandomKey(
            TypeHelper::int(openssl_cipher_iv_length(static::CRYPT_METHOD)),
        );
        $keySaltBinary = $security->generateRandomKey(static::CRYPT_KEY_SALT_BYTES);
        $keyBinary = $this->generateIdentityEncodeKey($keySaltBinary);
        $tagBinary = null;
        $rawData = json_encode([
            'id' => $id,
            'authKey' => $authKey,
            'duration' => $duration,
        ], JSON_THROW_ON_ERROR);
        $cryptedData = openssl_encrypt(
            $rawData,
            static::CRYPT_METHOD,
            $keyBinary,
            OPENSSL_RAW_DATA,
            $ivBinary,
            $tagBinary,
            '',
            16,
        );
        $result = StringHelper::base64UrlEncode(implode('', [
            $ivBinary,
            $keySaltBinary,
            $tagBinary,
            $cryptedData,
        ]));
        Yii::endProfile('createIdentityCookieValue', __METHOD__);
        return $result;
    }

    /**
     * Returns null when the value cannot be decrypted or does not have the expected data
     *
     * @return array{id: int|string, authKey: string, duration: int}|null
     */
    private function decodeIdentityCookieValue(string $value): ?array
    {
        Yii::beginProfile('decodeIdentityCookieValue', __METHOD__);
        try {
            $value = @StringHelper::base64UrlDecode($value);
            if (!$value) {
                return null;
            }

            $ivLen = TypeHelper::int(openssl_cipher_iv_length(static::CRYPT_METHOD));
            $ivBinary = substr($value, 0, $ivLen);
            if (strlen($value) < $ivLen) {
                return null;
            }
            $value = substr($value, $ivLen);

            $keySaltBinary = substr($value, 0, static::CRYPT_KEY_SALT_BYTES);
            if (strlen($keySaltBinary) < static::CRYPT_KEY_SALT_BYTES) {
                return null;
            }
            $value = substr($value, static::CRYPT_KEY_SALT_BYTES);

            $tagBinary = substr($value, 0, 16);
            if (strlen($tagBinary) < 16) {
                return null;
            }

            $value = substr($value, 16);
            if (strlen($value) < 1) {
                return null;
            }

            $decoded = @openssl_decrypt(
                $value,
                static::CRYPT_METHOD,
                $this->generateIdentityEncodeKey($keySaltBinary),
                OPENSSL_RAW_DATA,
                $ivBinary,
                $tagBinary,
            );
            if (!$decoded) {
                return null;
            }

            $json = json_decode($decoded, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
                return null;
            }

            $id = $json['id'] ?? null;
            $authKey = $json['authKey'] ?? null;
            $duration = $json['duration'] ?? null;
            if (!(is_int($id) || is_string($id)) || !is_string($authKey) || !is_int($duration)) {
                return null;
            }

            return [
                'id' => $id,
                'authKey' => $authKey,
                'duration' => $duration,
            ];
        } finally {
            Yii::endProfile('decodeIdentityCookieValue', __METHOD__);
        }
    }

    private function generateIdentityEncodeKey(string $saltBinary): string
    {
        Yii::beginProfile('generateIdentityEncodeKey', __METHOD__);
        $result = Yii::$app->security->pbkdf2(
            'sha512',
            $saltBinary,
            $this->identityFixedKey ?? throw new LogicException('identityFixedKey is not configured'),
            1000,
            static::CRYPT_KEY_BITS / 8,
        );
        Yii::endProfile('generateIdentityEncodeKey', __METHOD__);
        return $result;
    }
}
