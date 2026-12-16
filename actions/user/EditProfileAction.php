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
use app\components\helpers\EnvironmentText;
use app\components\helpers\TypeHelper;
use app\models\Environment;
use app\models\Language;
use app\models\ProfileForm;
use app\models\Region;
use yii\db\Exception as DbException;
use yii\helpers\ArrayHelper;
use yii\web\ServerErrorHttpException;
use yii\web\ViewAction as BaseAction;

use function is_array;
use function sprintf;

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
                $envId = $this->saveEnvironment($form);
                if ($envId !== false) {
                    $saved = Yii::$app->db->transactionEx(static function () use ($ident, $form, $envId): bool {
                        $ident->attributes = $form->attributes;
                        $ident->env_id = $envId;
                        return $ident->save();
                    });
                    if ($saved) {
                        $this->controller->redirect(['user/profile']);
                        return null;
                    }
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

    /**
     * Saves the capture environment of the form and returns its ID, or null when the form has none
     *
     * Returns false, with an error on the form, when the environment cannot be saved.
     */
    private function saveEnvironment(ProfileForm $form): int|false|null
    {
        try {
            $text = EnvironmentText::normalize(TypeHelper::stringOrNull($form->env) ?? '');
            return $text === null ? null : self::findOrCreateEnvironmentId($text);
        } catch (DbException | RuntimeException $e) {
            Yii::error($e, __METHOD__);
            $form->addError(
                'env',
                Yii::t('app-user', 'Could not save your capture environment. Please try again.'),
            );
            return false;
        }
    }

    /**
     * Returns the ID of the environment of the text, inserting it when it is new
     *
     * Another request may insert the same text at the same time; the insert then does nothing,
     * and the row it inserted is read instead.
     *
     * @throws DbException
     * @throws RuntimeException when the row is not found after the insert
     */
    private static function findOrCreateEnvironmentId(string $text): int
    {
        $hash = EnvironmentText::hash($text);
        $model = Environment::findOne(['sha256sum' => $hash]);
        if ($model !== null) {
            return $model->id;
        }

        Environment::getDb()
            ->createCommand()
            ->upsert(Environment::tableName(), ['sha256sum' => $hash, 'text' => $text], false)
            ->execute();

        $model = Environment::findOne(['sha256sum' => $hash])
            ?? throw new RuntimeException('Could not find the environment after inserting it');
        return $model->id;
    }
}
