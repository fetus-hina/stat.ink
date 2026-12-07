<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\IPHelper;
use app\components\helpers\TypeHelper;
use app\components\helpers\UserAgentHelper;
use app\models\User;
use yii\web\View;

/**
 * @var User $user
 * @var View $this
 * @var string $lang
 * @var string|null $new
 * @var string|null $old
 */

$req = Yii::$app->request;
$t = static fn (
  string $message,
  array $params = [],
  string $category = 'app-email',
): string => Yii::t($category, $message, $params, $lang);

echo implode("\n", [
  $t('Your email address has been changed.'),
  '',
  sprintf('%s %s', $t('Old:'), !TypeHelper::isBlank($old) ? $old : $t('(Empty)')),
  sprintf('%s %s', $t('New:'), !TypeHelper::isBlank($new) ? $new : $t('(Empty)')),
  '',
  sprintf('%s %s', $t('IP Address:'), $req->userIP),
  sprintf('%s %s', $t('Rev. lookup:'), IPHelper::reverseLookup($req->userIP) ?: $t('(Failed)')),
  vsprintf('%s %s', [
    $t('Estimated location:'),
    IPHelper::getLocationByIP($req->userIP, $lang) ?: $t('(Unknown)'),
  ]),
  vsprintf('%s %s', [
    $t('Terminal:'),
    UserAgentHelper::summary($req->userAgent, null, $lang) ?: $t('(Unknown)'),
  ]),
]) . "\n";
