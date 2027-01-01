<?php

/**
 * @copyright Copyright (C) 2026-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\actions\user\traits;

use Throwable;
use Yii;
use app\enums\HttpStatus;
use yii\db\Transaction;
use yii\helpers\Url;
use yii\web\Response;
use yii\web\Session;

trait UpdateLoginFailureTrait
{
    /**
     * Rolls back the update of a login link, logs the reason and asks the user to try again later
     */
    private static function failToUpdateLogin(
        Transaction $transaction,
        Session $session,
        Response $response,
        string|Throwable $reason,
    ): Response {
        $transaction->rollBack();
        Yii::error($reason, static::class);
        $session->addFlash('warning', Yii::t('app-user', 'Please try again later.'));
        return $response->redirect(Url::to(['user/profile'], true), HttpStatus::SeeOther->value);
    }
}
