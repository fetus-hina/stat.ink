<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use RuntimeException;
use Yii;
use app\components\helpers\TypeHelper;
use app\models\Environment;
use app\models\Language;
use app\models\ProfileForm;
use app\models\Region;
use yii\helpers\ArrayHelper;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use function base64_encode;
use function hash;
use function is_array;
use function preg_last_error_msg;
use function preg_replace;
use function rtrim;
use function sprintf;
use function trim;

final class EditProfileAction extends BaseAction
{
    #[Override]
    public function run(): ?string
    {
        $request = Yii::$app->request;
        if (($ident = Yii::$app->user->getIdentity()) === null) {
            throw new ServerErrorHttpException();
        }
        $form = new ProfileForm();
        if ($request->isPost) {
            $params = $request->bodyParams;
            $form->load(is_array($params) ? $params : []);
            if ($form->validate()) {
                $saved = Yii::$app->db->transactionEx(function () use ($ident, $form): bool {
                    $ident->attributes = $form->attributes;
                    $ident->env_id = $this->findOrCreateEnvironmentId($form->env);
                    return $ident->save();
                });
                if ($saved) {
                    $this->controller->redirect(['user/profile']);
                    return null;
                }
            }
        } else {
            $form->attributes = $ident->attributes;
            // The settings that apply, as the profile shows them; a user may have no setting of the details,
            // which the form would show as its first option and save
            $form->blackout = $ident->blackoutMode->value;
            $form->blackout_list = $ident->blackoutListMode->value;
            if ($ident->env !== null) {
                $form->env = $ident->env->text;
            }
        }

        return $this->controller->render('edit-profile', [
            'user' => $ident,
            'form' => $form,
            'languages' => ArrayHelper::map(
                Language::find()->orderBy('name')->all(),
                'id',
                static fn (Language $row): string => sprintf('%s / %s', $row->name, $row->name_en),
            ),
            'regions' => ArrayHelper::map(
                Region::find()->orderBy('id')->all(),
                'id',
                static fn (Region $row): string => Yii::t('app-region', $row->name),
            ),
        ]);
    }

    protected function findOrCreateEnvironmentId(mixed $text): ?int
    {
        $text = preg_replace('/\x0d\x0a|\x0d|\x0a/', "\n", TypeHelper::stringOrNull($text) ?? '')
            ?? throw new RuntimeException(preg_last_error_msg());
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $hash = rtrim(base64_encode(hash('sha256', $text, true)), '=');
        $model = Environment::findOne(['sha256sum' => $hash]);
        if ($model !== null) {
            return $model->id;
        }

        $model = new Environment();
        $model->sha256sum = $hash;
        $model->text = $text;
        if (!$model->save()) {
            throw new RuntimeException('Could not save the environment');
        }
        return $model->id;
    }
}
