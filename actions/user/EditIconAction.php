<?php

/**
 * @copyright Copyright (C) 2016-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Override;
use Throwable;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\enums\HttpStatus;
use app\models\EditIconForm;
use app\models\User;
use app\models\UserIcon;
use yii\helpers\Json;
use yii\web\Response;
use yii\web\ServerErrorHttpException;
use yii\web\UploadedFile;
use yii\web\ViewAction as BaseAction;

use function file_get_contents;
use function is_file;
use function is_readable;

final class EditIconAction extends BaseAction
{
    #[Override]
    public function run(): string|Response
    {
        $request = Yii::$app->getRequest();
        if (($user = Yii::$app->user->identity) === null) {
            throw new ServerErrorHttpException('Internal Server Error');
        }
        if ($request->isPost) {
            $message = null;
            $isUpdated = false;
            try {
                switch (TypeHelper::stringOrNull($request->post('action')) ?? '') {
                    case 'delete':
                        $isUpdated = self::deleteIcon($user);
                        break;

                    case 'update':
                        $model = EditIconForm::validateData([
                            'image' => UploadedFile::getInstanceByName('image'),
                        ]);
                        if ($model->hasErrors()) {
                            $message = $model->getFirstError('image');
                            break;
                        }
                        $isUpdated = self::updateIcon($user, TypeHelper::instanceOf($model->image, UploadedFile::class));
                        break;
                }
            } catch (Throwable $e) {
                Yii::error($e, __METHOD__);
            }

            if ($isUpdated) {
                Yii::$app->session->addFlash(
                    'success',
                    Yii::t('app-user', 'Your profile icon has been updated.'),
                );
                return $this->controller->redirect(['user/profile'], HttpStatus::SeeOther->value);
            }

            Yii::$app->session->addFlash(
                'danger',
                TypeHelper::nonEmptyStringOrNull($message)
                    ?? Yii::t('app-user', 'Could not update your icon. Please try again.'),
            );
        }
        return $this->controller->render('edit-icon', [
            'user' => $user,
            'current' => $user->userIcon,
        ]);
    }

    private static function deleteIcon(User $user): bool
    {
        if (($current = $user->userIcon) === null) {
            return true;
        }

        if (!Yii::$app->db->transactionEx(static fn (): bool => DeleteResult::isDeleted($current->delete()))) {
            Yii::error('Could not delete the icon', __METHOD__);
            return false;
        }

        return true;
    }

    private static function updateIcon(User $user, UploadedFile $image): bool
    {
        if (!is_file($image->tempName) || !is_readable($image->tempName)) {
            Yii::error('Could not read the uploaded icon', __METHOD__);
            return false;
        }

        $binary = file_get_contents($image->tempName);
        if ($binary === false) {
            Yii::error('Could not read the uploaded icon', __METHOD__);
            return false;
        }
        if ($binary === '') {
            Yii::error('The uploaded icon is empty', __METHOD__);
            return false;
        }

        $category = __METHOD__;
        return Yii::$app->db->transactionEx(static function () use ($user, $binary, $category): bool {
            if (($current = $user->userIcon) !== null && !DeleteResult::isDeleted($current->delete())) {
                Yii::error('Could not delete the current icon', $category);
                return false;
            }

            $icon = UserIcon::createNew($user->id, $binary);
            if (!$icon->save()) {
                Yii::error('Could not save the icon: ' . Json::encode($icon->getErrors()), $category);
                return false;
            }

            return true;
        });
    }
}
