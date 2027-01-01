<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

use function is_string;

final class UserStatSplatfest2Form extends Model
{
    use ValidateDataTrait;

    /**
     * @var string|null
     */
    public mixed $region = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['region'], 'default', 'value' => null],
            [['region'], 'string'],
            [['region'], 'exist',
                'targetClass' => Region2::class,
                'targetAttribute' => ['region' => 'key'],
            ],
        ];
    }

    /**
     * Returns the key of the region asked for, or null if none is asked for or it is not valid
     *
     * The form must have been validated.
     */
    public function regionKey(): ?string
    {
        return is_string($this->region) && $this->region !== '' && !$this->hasErrors()
            ? $this->region
            : null;
    }
}
