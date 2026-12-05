<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use yii\base\Model;
use yii\web\ServerErrorHttpException;

final class Battle2DeleteForm extends Model
{
    /**
     * @var int|string|null
     */
    public mixed $battle = null;
    /**
     * @var string|null
     */
    public mixed $agree = null;

    #[Override]
    public function rules(): array
    {
        $agreeErrorMessage = Yii::t('app', 'You must agree to the above to delete this battle.');
        return [
            [['battle'], 'required'],
            [['agree'], 'required', 'message' => $agreeErrorMessage],
            [['battle'], 'integer'],
            [['battle'], 'exist',
                'targetClass' => Battle2::class,
                'targetAttribute' => 'id',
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

    public function delete(): bool
    {
        if (!$this->validate()) {
            return false;
        }
        if (!$model = Battle2::findOne(['id' => $this->battle])) {
            return false;
        }
        if ($model->user_id != Yii::$app->user->id) {
            throw new ServerErrorHttpException('User mismatch and logic error');
        }
        return !!$model->delete();
    }
}
