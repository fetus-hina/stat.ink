<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\helpers\userPlayedWith3;

use NoDiscard;
use Throwable;
use Yii;
use app\components\helpers\CriticalSection;
use app\components\helpers\Resource;
use app\models\User;

use function hash_hmac;
use function sprintf;

trait LockTrait
{
    /**
     * @return Resource<string>|null
     */
    #[NoDiscard('the returned Resource undoes its work when it is dropped')]
    private static function tryLock(string $tableName, User $user): ?Resource
    {
        try {
            return CriticalSection::lock(
                name: hash_hmac(
                    'sha256',
                    sprintf('%d@%s', $user->id, $tableName),
                    static::class,
                ),
                timeout: 60,
                mutex: Yii::$app->pgMutex,
            );
        } catch (Throwable) {
        }

        return null;
    }
}
