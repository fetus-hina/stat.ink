<?php

/**
 * @copyright Copyright (C) 2024-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\base\Model;

final class RenameScreenNameForm extends Model
{
    public string|null $screen_name = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name'], 'required'],
            [['screen_name'], 'string', 'max' => 15],
            [['screen_name'], 'match',
                'pattern' => '/^[a-zA-Z0-9_]{1,15}$/',
                'message' => Yii::t('app-user', '{attribute} must be at most 15 alphanumeric or underscore characters.'),
            ],
            [['screen_name'], 'compare',
                'compareValue' => Yii::$app->user->getIdentity()?->screen_name,
                'operator' => '!==',
                'message' => Yii::t('app-user', 'You cannot use the same {attribute} as your current one.', [
                    'attribute' => Yii::t('app', 'Screen Name'),
                ]),
            ],
            [['screen_name'], 'unique',
                'skipOnError' => true,
                'targetClass' => User::class,
                'targetAttribute' => ['screen_name'],
                'message' => Yii::t('app-user', 'This {attribute} is already in use.'),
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
            'screen_name' => Yii::t('app-user', 'New Screen Name (Login Name)'),
        ];
    }
}
