<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class UserStatReportForm extends Model
{
    use ValidateDataTrait;

    /**
     * @var int|string|null
     */
    public mixed $year = null;
    /**
     * @var int|string|null
     */
    public mixed $month = null;

    private int $maxYear = 0;

    /**
     * The latest year that can be requested (not a form attribute)
     */
    public function setMaxYear(int $maxYear): void
    {
        $this->maxYear = $maxYear;
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['year'], 'required'],
            [['year'], 'integer',
                'min' => 2015,
                'max' => $this->maxYear,
            ],
            [['month'], 'integer',
                'min' => 1,
                'max' => 12,
            ],
        ];
    }
}
