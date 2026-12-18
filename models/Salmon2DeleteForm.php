<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use Yii;
use app\components\helpers\db\DeleteResult;
use yii\base\Model;
use yii\web\ServerErrorHttpException;

final class Salmon2DeleteForm extends Model
{
    public ?Salmon2 $model = null;
    /**
     * @var string|null
     */
    public mixed $agree = null;

    #[Override]
    public function rules(): array
    {
        $agreeErrorMessage = Yii::t('app-salmon2', 'You must agree to the above to delete this job.');
        return [
            [['agree'], 'required',
                'message' => $agreeErrorMessage,
            ],
        ];
    }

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

        if (($model = $this->model) === null) {
            throw new ServerErrorHttpException('The job is not set');
        }

        if (!$model->isEditable) {
            throw new ServerErrorHttpException('User mismatch and logic error');
        }

        return DeleteResult::isDeleted($model->delete());
    }
}
