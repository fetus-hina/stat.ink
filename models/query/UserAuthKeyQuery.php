<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\query;

use app\components\helpers\db\Now;
use app\models\UserAuthKey;
use yii\db\ActiveQuery;

/**
 * @extends ActiveQuery<UserAuthKey>
 */
final class UserAuthKeyQuery extends ActiveQuery
{
    /**
     * Finds the keys that have not expired
     */
    public function valid(): self
    {
        return $this->andWhere(['>=', '{{user_auth_key}}.[[expires_at]]', new Now()]);
    }
}
