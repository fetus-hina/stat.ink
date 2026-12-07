<?php

/**
 * @copyright Copyright (C) 2020-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\behaviors;

use Override;
use Throwable;
use app\models\HttpClientHint;
use yii\behaviors\AttributeBehavior;
use yii\db\ActiveRecord;

final class ClientHintBehavior extends AttributeBehavior
{
    /**
     * @var array<string, string|list<string>>
     */
    #[Override]
    public $attributes = [
        ActiveRecord::EVENT_BEFORE_INSERT => [
            'client_hint_id',
        ],
    ];

    #[Override]
    protected function getValue($event): ?int
    {
        try {
            if (($model = HttpClientHint::findOrCreate()) === null) {
                return null;
            }

            return $model->id;
        } catch (Throwable $e) {
            return null;
        }
    }
}
