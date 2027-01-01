<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components;

use Closure;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\UserAuthKey;
use yii\db\Connection;
use yii\db\Exception as DbException;
use yii\helpers\Json;

use function vsprintf;

/**
 * Issues and saves the auth keys of the users
 *
 * Take it from the DI container, where the tests replace how it saves the keys.
 */
final readonly class UserAuthKeyIssuer
{
    /**
     * @param (Closure(UserAuthKey): bool)|null $save Saves a key, in place of UserAuthKey::save()
     * @param (Closure(): Connection)|null $getDb Returns the connection that saves the keys
     */
    public function __construct(
        private ?Closure $save = null,
        private ?Closure $getDb = null,
    ) {
    }

    /**
     * Issues and saves a new auth key, and returns its raw value
     *
     * @return string|null The raw key, or null if it was not saved
     * @throws DbException if the database fails inside a transaction, which the error aborts (PostgreSQL)
     */
    public function issue(int $userId): ?string
    {
        $model = new UserAuthKey(['user_id' => $userId]);

        try {
            if (!$this->save($model)) {
                Yii::error(
                    vsprintf("Failed to save an auth key for user '%s': %s", [
                        (string)$userId,
                        Json::encode($model->getFirstErrors()),
                    ]),
                    __METHOD__,
                );
                return null;
            }
        } catch (DbException $e) {
            // An error inside a transaction aborts it (PostgreSQL), so let the caller handle it
            if ($this->getDb()->getTransaction() !== null) {
                throw $e;
            }

            // Do not log the message; it contains the executed SQL with the auth key hash
            Yii::error(
                vsprintf("Failed to save an auth key for user '%s': database error (SQLSTATE %s)", [
                    (string)$userId,
                    TypeHelper::stringOrNull($e->errorInfo[0] ?? null) ?? 'unknown',
                ]),
                __METHOD__,
            );
            return null;
        }

        return $model->auth_key_raw;
    }

    private function save(UserAuthKey $model): bool
    {
        return $this->save !== null ? ($this->save)($model) : $model->save();
    }

    private function getDb(): Connection
    {
        return $this->getDb !== null ? ($this->getDb)() : UserAuthKey::getDb();
    }
}
