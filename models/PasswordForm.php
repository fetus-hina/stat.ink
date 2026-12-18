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

final class PasswordForm extends Model
{
    /**
     * Sets a new password for a user who has disabled their password.
     * The current password is not asked (they re-authenticate with a passkey).
     */
    public const string SCENARIO_SET = 'set';

    /**
     * @var string|null
     */
    public mixed $screen_name = null;
    /**
     * @var string|null
     */
    public mixed $password = null;
    /**
     * @var string|null
     */
    public mixed $new_password = null;
    /**
     * @var string|null
     */
    public mixed $new_password_repeat = null;

    #[Override]
    public function rules(): array
    {
        return [
            [['screen_name', 'new_password', 'new_password_repeat'], 'required'],
            [['password'], 'required', 'except' => self::SCENARIO_SET],
            [['screen_name'], 'exist',
                'targetClass' => User::class,
                'targetAttribute' => 'screen_name',
            ],
            [['new_password'], 'string', 'min' => 10],
            [['new_password_repeat'], 'compare',
                'compareAttribute' => 'new_password',
                'operator' => '===',
            ],
            [['password'], 'validateOldPassword', 'except' => self::SCENARIO_SET],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'screen_name' => Yii::t('app-user', 'Screen Name (Login Name)'),
            'password' => Yii::t('app-user', 'Current Password'),
            'new_password' => Yii::t('app-user', 'New Password'),
            'new_password_repeat' => Yii::t('app-user', 'New Password (again)'),
        ];
    }

    public function validateOldPassword(string $attribute, mixed $model): void
    {
        if ($this->hasErrors()) {
            return;
        }
        $user = User::findOne(['screen_name' => $this->screen_name]);
        if ($user === null || !$user->validatePassword($this->password)) {
            $this->addError(
                $attribute,
                Yii::t('yii', '{attribute} is invalid.', ['attribute' => $this->getAttributeLabel('password')]),
            );
        }
    }
}
