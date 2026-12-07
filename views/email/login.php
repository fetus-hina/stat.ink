<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\IPHelper;
use app\components\helpers\UserAgentHelper;
use app\models\LoginMethod;
use app\models\User;
use yii\web\View;

/**
 * @var LoginMethod|null $method
 * @var User $user
 * @var View $this
 */

$req = Yii::$app->request;
$lang = ($user->emailLang !== null ? $user->emailLang->lang : null) ?? 'en-US';
$t = static fn (
  string $message,
  array $params = [],
  string $category = 'app-email',
): string => Yii::t($category, $message, $params, $lang);

echo implode("\n", [
  $t('There was a new login on {site}.', ['site' => Yii::$app->name]),
  '',
  sprintf('%s %s', $t('IP Address:'), $req->userIP),
  sprintf('%s %s', $t('Rev. lookup:'), IPHelper::reverseLookup($req->userIP) ?: $t('(Failed)')),
  vsprintf('%s %s', [
    $t('Estimated location:'),
    IPHelper::getLocationByIP($req->userIP, $lang) ?: $t('(Unknown)'),
  ]),
  sprintf('%s %s', $t('Login method:'), $method !== null ? $t($method->name) : $t('(Unknown)')),
  vsprintf('%s %s', [
    $t('Terminal:'),
    UserAgentHelper::summary($req->userAgent, null, $lang) ?: $t('(Unknown)'),
  ]),
]) . "\n";
