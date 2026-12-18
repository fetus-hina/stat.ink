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
use app\attributes\Extendable;
use app\attributes\Implement;
use app\attributes\InjectTo;
use app\components\UserAuthKeyIssuer;
use app\components\helpers\TypeHelper;
use app\models\User;
use app\models\UserAuthKey;
use yii\db\Exception as DbException;
use yii\web\IdentityInterface;

use function trim;

use const SORT_DESC;

/**
 * Implements IdentityInterface for the users
 *
 * The tests of the web user component extend the model to override findIdentity() and validateAuthKey().
 */
#[InjectTo([User::class])]
#[Implement([IdentityInterface::class])]
#[Extendable]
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

    /**
     * @throws DbException if the database fails inside a transaction
     */
    private function issueAuthKey(): ?string
    {
        return TypeHelper::instanceOf(Yii::createObject(UserAuthKeyIssuer::class), UserAuthKeyIssuer::class)
            ->issue($this->getId());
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
            ->valid()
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
