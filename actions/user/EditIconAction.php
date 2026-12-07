<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user;

use Exception;
use Override;
use Throwable;
use Yii;
use app\components\helpers\TypeHelper;
use app\components\helpers\db\DeleteResult;
use app\models\EditIconForm;
use app\models\UserIcon;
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
            try {
                switch (TypeHelper::stringOrNull($request->post('action')) ?? '') {
                    case 'delete':
                        if (($current = $user->userIcon) !== null) {
                            $deleted = Yii::$app->db->transactionEx(
                                static fn (): bool => (int)$current->delete() > 0,
                            );
                            if (!$deleted) {
                                throw new Exception();
                            }
                        }
                        Yii::$app->session->addFlash(
                            'success',
                            Yii::t('app-user', 'Your profile icon has been updated.'),
                        );
                        return $this->controller->redirect(['user/profile'], 303);

                    case 'update':
                        $model = EditIconForm::validateData([
                            'image' => UploadedFile::getInstanceByName('image'),
                        ]);
                        if ($model->hasErrors()) {
                            $message = $model->getFirstError('image');
                            break;
                        }
                        $transaction = Yii::$app->db->beginTransaction();
                        try {
                            if (($current = $user->userIcon) !== null) {
                                if (!DeleteResult::isDeleted($current->delete())) {
                                    throw new Exception();
                                }
                            }
                            $image = TypeHelper::instanceOf($model->image, UploadedFile::class);
                            if (!is_file($image->tempName) || !is_readable($image->tempName)) {
                                throw new Exception();
                            }
                            $binary = file_get_contents($image->tempName);
                            if (TypeHelper::isBlank($binary)) {
                                throw new Exception();
                            }
                            $icon = UserIcon::createNew($user->id, $binary);
                            if (!$icon->save()) {
                                throw new Exception();
                            }
                            $transaction->commit();
                            Yii::$app->session->addFlash(
                                'success',
                                Yii::t('app-user', 'Your profile icon has been updated.'),
                            );
                            return $this->controller->redirect(['user/profile'], 303);
                        } catch (Throwable $e) {
                            $transaction->rollBack();
                            throw $e;
                        }
                }
            } catch (Throwable $e) {
                Yii::error($e, __METHOD__);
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
}
