<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use app\components\helpers\db\Now;
use app\models\UserAuthKey;
use yii\db\ActiveQuery;

/**
 * The query of UserAuthKey, which finds the expired keys as well
 *
 * A query that checks a key, to authenticate a user for example, must call valid(), or an expired key restores the
 * session.
 *
 * @extends ActiveQuery<UserAuthKey>
 */
final class UserAuthKeyQuery extends ActiveQuery
{
    /**
     * Finds the keys that have not expired, which a query that checks a key must call
     */
    public function valid(): self
    {
        return $this->andWhere(['>=', '{{user_auth_key}}.[[expires_at]]', new Now()]);
    }
}
