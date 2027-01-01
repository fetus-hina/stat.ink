<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use app\enums\HttpStatus;
use app\models\UserLanguageForm;
use yii\web\Cookie;
use yii\web\ViewAction as BaseAction;

use function time;

final class LanguageAction extends BaseAction
{
    private ?string $previousLanguage = null;

    #[Override]
    public function init(): void
    {
        $this->previousLanguage = Yii::$app->language;
        Yii::$app->language = 'en-US';
        parent::init();
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function run(): array
    {
        $response = Yii::$app->getResponse();
        $response->format = 'json';

        $form = $this->makeValidationModel();
        $form->language = TypeHelper::stringOrNull(Yii::$app->getRequest()->post('language'));
        if (!$form->validate()) {
            $response->statusCode = HttpStatus::BadRequest->value;
            return ['errors' => $form->getErrors()];
        }

        $response->cookies->add(
            new Cookie([
                'name' => 'language',
                'value' => $form->language,
                'expire' => time() + 86400 * 366,
            ]),
        );

        return [
            'previous' => $this->previousLanguage,
            'next' => $form->language,
        ];
    }

    private function makeValidationModel(): UserLanguageForm
    {
        return UserLanguageForm::validateData(['language' => null]);
    }
}
