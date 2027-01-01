<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class UserTimezoneForm extends Model
{
    use ValidateDataTrait;

    /**
     * @var string|null
     */
    public mixed $timezone = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['timezone'], 'required'],
            [['timezone'], 'exist',
                'targetClass' => Timezone::class,
                'targetAttribute' => 'identifier',
            ],
        ];
    }
}
