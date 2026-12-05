<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\base\Model;

final class EmailForm extends Model
{
    /** @var string|array<mixed>|null */
    public mixed $email = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['email'], 'trim'],
            [['email'], 'email',
                'checkDNS' => true,
                'enableIDN' => false,
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'email' => Yii::t('app', 'Email'),
        ];
    }
}
