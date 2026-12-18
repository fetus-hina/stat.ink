<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use app\models\HttpUserAgent;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveRecord;

final class UserAgentBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        ActiveRecord::EVENT_BEFORE_INSERT => [ 'user_agent_id' ],
    ];

    #[Override]
    protected function getValue($event): ?int
    {
        if (($model = HttpUserAgent::findOrCreate()) === null) {
            return null;
        }

        return $model->id;
    }
}
