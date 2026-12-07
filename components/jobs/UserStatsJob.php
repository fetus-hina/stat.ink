<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\jobs;

use Override;
use RuntimeException;
use Yii;
use app\components\helpers\CriticalSection;
use app\components\helpers\CriticalSectionBusyException;
use app\components\helpers\UserStatsV3;
use app\models\User;
use app\models\UserStat2;
use app\models\UserStat3;
use yii\base\BaseObject;
use yii\helpers\Json;
use yii\queue\RetryableJobInterface;

use function hash_hmac;
use function sprintf;
use function vsprintf;

final class UserStatsJob extends BaseObject implements RetryableJobInterface
{
    use JobPriority;

    private const int TTR_SEC = 300;
    private const int MAX_ATTEMPTS = 5;
    private const int LOCK_TIMEOUT_SEC = 60;

    public int|string|null $user = null;
    public ?int $version = null;

    #[Override]
    public function execute($queue): void
    {
        $user = User::find()
            ->andWhere(['id' => (int)$this->user])
            ->limit(1)
            ->one();
        if ($user === null) {
            return;
        }

        switch ($this->version) {
            case 1:
                break;

            case 2:
                $lock = null;
                try {
                    $lock = UserStat2::getLock($user->id, self::LOCK_TIMEOUT_SEC, false);
                    if ($lock === false) {
                        throw new CriticalSectionBusyException(
                            sprintf('Could not get the UserStat2 lock for user #%d', $user->id),
                        );
                    }

                    $stats = $user->userStat2 ?? Yii::createObject([
                        'class' => UserStat2::class,
                        'user_id' => $user->id,
                    ]);
                    if (!$stats->makeUpdate()->save()) {
                        throw new RuntimeException(
                            vsprintf('Could not save the UserStat2 for user #%d: %s', [
                                $user->id,
                                Json::encode($stats->getErrors()),
                            ]),
                        );
                    }
                } finally {
                    unset($lock);
                }
                break;

            case 3:
                $lock = CriticalSection::lock(
                    hash_hmac('sha256', (string)$user->id, UserStat3::class),
                    self::LOCK_TIMEOUT_SEC,
                    Yii::$app->pgMutex,
                );
                try {
                    if (!UserStatsV3::create($user)) {
                        throw new RuntimeException(
                            sprintf('Could not update the UserStat3 for user #%d', $user->id),
                        );
                    }
                } finally {
                    unset($lock);
                }
                break;

            default:
                break;
        }
    }

    /**
     * @inheritdoc
     *
     * A job reserved longer than this is released and retried.
     * This keeps the queue's default, which the job used before it became retryable.
     */
    #[Override]
    public function getTtr(): int
    {
        return self::TTR_SEC;
    }

    /**
     * @inheritdoc
     *
     * Retries only when another job for the same user holds the stats lock.
     * Other errors, including a run killed at the TTR, are not retried.
     * The retry runs after the TTR expires.
     */
    #[Override]
    public function canRetry($attempt, $error): bool
    {
        return $error instanceof CriticalSectionBusyException
            && $attempt < self::MAX_ATTEMPTS;
    }

    public static function pushQueue3(User $user): void
    {
        Yii::$app->queue
            ->priority(self::getJobPriority())
            ->push(new self([
                'version' => 3,
                'user' => $user->id,
            ]));
    }
}
