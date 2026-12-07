<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use Yii;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveRecord;
use yii\web\Request as WebRequest;

final class RemoteAddrBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        ActiveRecord::EVENT_BEFORE_INSERT => [ 'remote_addr' ],
    ];

    #[Override]
    protected function getValue($event): ?string
    {
        $request = Yii::$app->getRequest();
        return $request instanceof WebRequest ? $request->getUserIP() : null;
    }
}
