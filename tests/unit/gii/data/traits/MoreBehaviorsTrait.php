<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\gii\data\traits;

use app\attributes\Behavior;
use app\attributes\InjectTo;
use app\tests\unit\gii\data\behaviors\FillsSecretBehavior;
use yii\base\Model;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveRecord;

#[InjectTo(['app\models\Qux'])]
#[Behavior(FillsSecretBehavior::class, fills: ['secret'])]
#[Behavior(
    AttributeBehavior::class,
    config: [
        'attributes' => [
            ActiveRecord::EVENT_BEFORE_INSERT => ['token'],
            Model::EVENT_BEFORE_VALIDATE => 'name',
        ],
        'value' => 'abc',
    ],
)]
trait MoreBehaviorsTrait
{
}
