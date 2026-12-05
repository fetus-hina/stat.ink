<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\base\Model;

final class BattleDeleteForm extends Model
{
    /**
     * @var string|null
     */
    public mixed $agree = null;

    #[Override]
    public function rules(): array
    {
        $agreeErrorMessage = Yii::t('app', 'You must agree to the above to delete this battle.');
        return [
            [['agree'], 'required',
                'message' => $agreeErrorMessage,
            ],
            [['agree'], 'compare', 'compareValue' => 'yes', 'operator' => '===',
                'message' => $agreeErrorMessage,
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'agree' => Yii::t('app', 'Agreement'),
        ];
    }
}
