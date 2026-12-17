<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\Behavior;
use app\attributes\CustomQuery;
use app\attributes\InjectTo;
use app\components\behaviors\ClientHintBehavior;
use app\components\behaviors\RemoteAddrBehavior;
use app\components\behaviors\RemoteHostBehavior;
use app\components\behaviors\RemotePortBehavior;
use app\components\behaviors\TimestampBehavior;
use app\components\behaviors\UserAgentBehavior;
use app\models\User;
use app\models\UserLoginHistory;
use app\models\query\UserLoginHistoryQuery;

/**
 * Implements what gii does not generate for UserLoginHistory
 */
#[InjectTo([UserLoginHistory::class])]
#[CustomQuery(UserLoginHistoryQuery::class)]
#[Behavior(ClientHintBehavior::class)]
#[Behavior(RemoteAddrBehavior::class)]
#[Behavior(RemoteHostBehavior::class)]
#[Behavior(RemotePortBehavior::class)]
#[Behavior(TimestampBehavior::class)]
#[Behavior(UserAgentBehavior::class)]
trait UserLoginHistoryTrait
{
    /**
     * The last pseudo ID given in the process, which numbers the histories shown in order
     */
    private static int $pseudoIdCounter = 0;

    public ?string $remote_addr_masked = null;

    public static function login(User $user, int $methodId): ?self
    {
        $model = Yii::createObject([
            'class' => static::class,
            'user_id' => $user->id,
            'method_id' => $methodId,
        ]);
        return $model->save() ? $model : null;
    }

    public function getPseudoId(): ?string
    {
        if ($this->isNewRecord) {
            return null;
        }

        return (string)(++self::$pseudoIdCounter);
    }
}
