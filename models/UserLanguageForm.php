<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\base\Model;

final class UserLanguageForm extends Model
{
    use ValidateDataTrait;

    /**
     * @var string|null
     */
    public mixed $language = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['language'], 'required'],
            [['language'], 'exist',
                'targetClass' => Language::class,
                'targetAttribute' => 'lang',
            ],
        ];
    }
}
