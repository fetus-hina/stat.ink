<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\base\Model;

final class CauseOfDeathGroupForm extends Model
{
    /** @var string|array<mixed>|null */
    public mixed $level = null;

    #[Override]
    public function formName(): string
    {
        return 'group';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['level'], 'in', 'range' => ['canonical', 'main-weapon', 'type']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'level' => Yii::t('app', 'Grouping Level'),
        ];
    }
}
