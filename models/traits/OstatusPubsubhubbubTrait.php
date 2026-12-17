<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\Behavior;
use app\attributes\InjectTo;
use app\components\behaviors\TimestampBehavior;
use app\models\Battle;
use app\models\OstatusPubsubhubbub;
use app\models\User;
use app\models\query\OstatusPubsubhubbubQuery;
use yii\db\ActiveQuery;

/**
 * Implements what gii does not generate for OstatusPubsubhubbub
 *
 * @property User $topicUser
 */
#[InjectTo([OstatusPubsubhubbub::class])]
#[Behavior(TimestampBehavior::class)]
trait OstatusPubsubhubbubTrait
{
    #[Override]
    public static function find(): OstatusPubsubhubbubQuery
    {
        $query = new OstatusPubsubhubbubQuery(static::class);
        $query->init();
        return $query;
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getTopicUser(): ActiveQuery
    {
        return $this->hasOne(User::class, ['id' => 'topic']);
    }

    public function notify(Battle $battle): null
    {
        return null;
    }
}
