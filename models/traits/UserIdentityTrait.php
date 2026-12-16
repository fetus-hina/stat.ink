<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use LogicException;
use Override;
use SensitiveParameter;
use WeakMap;
use Yii;
use app\attributes\Implement;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\User;
use app\models\UserAuthKey;
use yii\db\Exception as DbException;
use yii\helpers\Json;
use yii\web\IdentityInterface;

use function trim;
use function vsprintf;

use const SORT_DESC;

/**
 * Implements IdentityInterface for the users
 */
#[InjectTo([User::class])]
#[Implement([IdentityInterface::class])]
trait UserIdentityTrait
{
    /**
     * The auth keys issued by getAuthKey(), held outside the instance so that the raw key is not serialized
     *
     * @var WeakMap<self, string>|null
     */
    private static ?WeakMap $issuedAuthKeys = null;

    /**
     * For IdentityInterface
     */
    #[Override]
    public static function findIdentity($id): ?static
    {
        return static::findOne(['id' => (int)$id]);
    }

    /**
     * For IdentityInterface
     */
    #[Override]
    public static function findIdentityByAccessToken(#[SensitiveParameter] $token, $type = null): ?static
    {
        return static::findOne(['api_key' => trim(TypeHelper::stringOrNull($token) ?? '')]);
    }

    /**
     * For IdentityInterface
     *
     * @throws LogicException if the user has no ID, before it is saved
     */
    #[Override]
    public function getId(): int
    {
        return TypeHelper::intOrNull($this->getAttribute('id'))
            ?? throw new LogicException('The user has no ID before it is saved');
    }

    /**
     * For IdentityInterface
     */
    #[Override]
    public function getAuthKey(): ?string
    {
        // yii\web\User::switchIdentity() calls this for the session and again for the identity cookie.
        // Issue (and save) only one key per instance; a failure is not cached so that a later call can retry.
        self::$issuedAuthKeys ??= new WeakMap();
        if (!isset(self::$issuedAuthKeys[$this])) {
            $authKey = $this->issueAuthKey();
            if ($authKey === null) {
                return null;
            }

            self::$issuedAuthKeys[$this] = $authKey;
        }

        return self::$issuedAuthKeys[$this];
    }

    private function issueAuthKey(): ?string
    {
        $newKeyModel = Yii::createObject([
            'class' => UserAuthKey::class,
            'user_id' => $this->id,
        ]);

        try {
            if (!$newKeyModel->save()) {
                Yii::error(
                    vsprintf("Failed to save an auth key for user '%s': %s", [
                        (string)$this->id,
                        Json::encode($newKeyModel->getFirstErrors()),
                    ]),
                    __METHOD__,
                );
                return null;
            }
        } catch (DbException $e) {
            // An error inside a transaction aborts it (PostgreSQL), so let the caller handle it
            if ($newKeyModel::getDb()->getTransaction() !== null) {
                throw $e;
            }

            // Do not log the message; it contains the executed SQL with the auth key hash
            Yii::error(
                vsprintf("Failed to save an auth key for user '%s': database error (SQLSTATE %s)", [
                    (string)$this->id,
                    TypeHelper::stringOrNull($e->errorInfo[0] ?? null) ?? 'unknown',
                ]),
                __METHOD__,
            );
            return null;
        }

        return $newKeyModel->auth_key_raw;
    }

    /**
     * For IdentityInterface
     */
    #[Override]
    public function validateAuthKey(#[SensitiveParameter] $authKey): bool
    {
        $authKey = trim((string)$authKey);

        // Do not use the raw auth key as the profiling token, so that it is not logged
        $profileToken = "user #{$this->id}";
        Yii::beginProfile($profileToken, __METHOD__);
        $query = UserAuthKey::find()
            ->andWhere([
                'user_id' => $this->id,
                'auth_key_hint' => UserAuthKey::raw2hint($authKey),
            ])
            ->orderBy([
                'id' => SORT_DESC,
            ]);

        $result = false;
        foreach ($query->each() as $authModel) {
            if ($authModel->validateHash($authKey)) {
                $result = true;
                break;
            }
        }
        Yii::endProfile($profileToken, __METHOD__);

        return $result;
    }
}
