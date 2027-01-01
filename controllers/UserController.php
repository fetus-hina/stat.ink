<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\user\ClearLoginWithDiscordAction;
use app\actions\user\ClearLoginWithGoogleAction;
use app\actions\user\ClearLoginWithTwitterAction;
use app\actions\user\DisablePasswordAction;
use app\actions\user\Download2Action;
use app\actions\user\Download3Action;
use app\actions\user\DownloadAction;
use app\actions\user\DownloadSalmon2Action;
use app\actions\user\EditEmailAction;
use app\actions\user\EditEmailVerifyAction;
use app\actions\user\EditIconAction;
use app\actions\user\EditPasswordAction;
use app\actions\user\EditProfileAction;
use app\actions\user\EditScreenNameAction;
use app\actions\user\LanguageAction;
use app\actions\user\LoginAction;
use app\actions\user\LoginHistoryAction;
use app\actions\user\LoginWithTwitterAction;
use app\actions\user\LogoutAction;
use app\actions\user\PasskeyAction;
use app\actions\user\PasskeyDeleteAction;
use app\actions\user\PasskeyLoginFinishAction;
use app\actions\user\PasskeyLoginStartAction;
use app\actions\user\PasskeyReauthFinishAction;
use app\actions\user\PasskeyReauthStartAction;
use app\actions\user\PasskeyRegisterFinishAction;
use app\actions\user\PasskeyRegisterStartAction;
use app\actions\user\PasskeySignupFinishAction;
use app\actions\user\PasskeySignupStartAction;
use app\actions\user\ProfileAction;
use app\actions\user\RecoveryKeyAction;
use app\actions\user\RecoveryKeyCreateAction;
use app\actions\user\RecoveryKeyDeleteAction;
use app\actions\user\RegenerateApikeyAction;
use app\actions\user\RegisterAction;
use app\actions\user\ResetPasswordApikeyAction;
use app\actions\user\ResetPasswordRecoveryKeyAction;
use app\actions\user\SlackAddAction;
use app\actions\user\SlackDeleteAction;
use app\actions\user\SlackSuspendAction;
use app\actions\user\SlackTestAction;
use app\actions\user\TimezoneAction;
use app\actions\user\UpdateLoginWithTwitterAction;
use app\actions\user\oauth2\LoginWithDiscordAction;
use app\actions\user\oauth2\LoginWithGoogleAction;
use app\actions\user\oauth2\UpdateLoginWithDiscordAction;
use app\actions\user\oauth2\UpdateLoginWithGoogleAction;
use app\components\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

final class UserController extends Controller
{
    #[Override]
    public $layout = 'main';

    #[Override]
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => [
                    'clear-login-with-discord',
                    'clear-login-with-google',
                    'clear-login-with-twitter',
                    'disable-password',
                    'download',
                    'download2',
                    'download3',
                    'edit-email',
                    'edit-email-verify',
                    'edit-icon',
                    'edit-password',
                    'edit-profile',
                    'edit-screen-name',
                    'login',
                    'login-history',
                    'login-with-discord',
                    'login-with-google',
                    'login-with-twitter',
                    'logout',
                    'passkey',
                    'passkey-delete',
                    'passkey-reauth-finish',
                    'passkey-reauth-start',
                    'passkey-login-finish',
                    'passkey-login-start',
                    'passkey-register-finish',
                    'passkey-register-start',
                    'passkey-signup-finish',
                    'passkey-signup-start',
                    'profile',
                    'recovery-key',
                    'recovery-key-create',
                    'recovery-key-delete',
                    'regenerate-apikey',
                    'register',
                    'reset-password-apikey',
                    'reset-password-recovery-key',
                    'slack-add',
                    'slack-delete',
                    'slack-suspend',
                    'slack-test',
                    'update-login-with-discord',
                    'update-login-with-google',
                    'update-login-with-twitter',
                ],
                'rules' => [
                    [
                        'actions' => [
                            'login',
                            'login-with-discord',
                            'login-with-google',
                            'login-with-twitter',
                            'passkey-login-finish',
                            'passkey-login-start',
                            'passkey-signup-finish',
                            'passkey-signup-start',
                            'register',
                            'reset-password-apikey',
                            'reset-password-recovery-key',
                        ],
                        'roles' => ['?'],
                        'allow' => true,
                    ],
                    [
                        'actions' => [
                            'clear-login-with-discord',
                            'clear-login-with-google',
                            'clear-login-with-twitter',
                            'disable-password',
                            'download',
                            'download2',
                            'download3',
                            'edit-email',
                            'edit-email-verify',
                            'edit-icon',
                            'edit-password',
                            'edit-profile',
                            'edit-screen-name',
                            'login-history',
                            'logout',
                            'passkey',
                            'passkey-delete',
                            'passkey-reauth-finish',
                            'passkey-reauth-start',
                            'passkey-register-finish',
                            'passkey-register-start',
                            'profile',
                            'recovery-key',
                            'recovery-key-create',
                            'recovery-key-delete',
                            'regenerate-apikey',
                            'slack-add',
                            'slack-delete',
                            'slack-suspend',
                            'slack-test',
                            'update-login-with-discord',
                            'update-login-with-google',
                            'update-login-with-twitter',
                        ],
                        'roles' => ['@'],
                        'allow' => true,
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    '*' => [ 'get' ],
                    'clear-login-with-discord' => [ 'post' ],
                    'clear-login-with-google' => [ 'post' ],
                    'clear-login-with-twitter' => [ 'post' ],
                    'disable-password' => [ 'get', 'post' ],
                    'edit-email' => [ 'get', 'post' ],
                    'edit-email-verify' => [ 'post' ],
                    'edit-icon' => [ 'get', 'post' ],
                    'edit-password' => [ 'get', 'post' ],
                    'edit-profile' => [ 'get', 'post' ],
                    'edit-screen-name' => [ 'get', 'post' ],
                    'language' => [ 'post' ],
                    'login' => [ 'get', 'post' ],
                    'logout' => [ 'post' ],
                    'passkey-delete' => [ 'post' ],
                    'passkey-login-finish' => [ 'post' ],
                    'passkey-login-start' => [ 'post' ],
                    'passkey-reauth-finish' => [ 'post' ],
                    'passkey-reauth-start' => [ 'post' ],
                    'passkey-register-finish' => [ 'post' ],
                    'passkey-register-start' => [ 'post' ],
                    'passkey-signup-finish' => [ 'post' ],
                    'passkey-signup-start' => [ 'post' ],
                    'recovery-key-create' => [ 'post' ],
                    'recovery-key-delete' => [ 'post' ],
                    'regenerate-apikey' => [ 'post' ],
                    'register' => [ 'get', 'post' ],
                    'reset-password-apikey' => [ 'get', 'post' ],
                    'reset-password-recovery-key' => [ 'get', 'post' ],
                    'slack-add' => [ 'get', 'post' ],
                    'slack-delete' => [ 'post' ],
                    'slack-suspend' => [ 'post' ],
                    'slack-test' => [ 'post' ],
                    'timezone' => [ 'post' ],
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'clear-login-with-discord' => ClearLoginWithDiscordAction::class,
            'clear-login-with-google' => ClearLoginWithGoogleAction::class,
            'clear-login-with-twitter' => ClearLoginWithTwitterAction::class,
            'disable-password' => DisablePasswordAction::class,
            'download' => DownloadAction::class,
            'download-salmon' => DownloadSalmon2Action::class,
            'download2' => Download2Action::class,
            'download3' => Download3Action::class,
            'edit-email' => EditEmailAction::class,
            'edit-email-verify' => EditEmailVerifyAction::class,
            'edit-icon' => EditIconAction::class,
            'edit-password' => EditPasswordAction::class,
            'edit-profile' => EditProfileAction::class,
            'edit-screen-name' => EditScreenNameAction::class,
            'language' => LanguageAction::class,
            'login' => LoginAction::class,
            'login-history' => LoginHistoryAction::class,
            'login-with-discord' => LoginWithDiscordAction::class,
            'login-with-google' => LoginWithGoogleAction::class,
            'login-with-twitter' => LoginWithTwitterAction::class,
            'logout' => LogoutAction::class,
            'passkey' => PasskeyAction::class,
            'passkey-delete' => PasskeyDeleteAction::class,
            'passkey-login-finish' => PasskeyLoginFinishAction::class,
            'passkey-login-start' => PasskeyLoginStartAction::class,
            'passkey-reauth-finish' => PasskeyReauthFinishAction::class,
            'passkey-reauth-start' => PasskeyReauthStartAction::class,
            'passkey-register-finish' => PasskeyRegisterFinishAction::class,
            'passkey-register-start' => PasskeyRegisterStartAction::class,
            'passkey-signup-finish' => PasskeySignupFinishAction::class,
            'passkey-signup-start' => PasskeySignupStartAction::class,
            'profile' => ProfileAction::class,
            'recovery-key' => RecoveryKeyAction::class,
            'recovery-key-create' => RecoveryKeyCreateAction::class,
            'recovery-key-delete' => RecoveryKeyDeleteAction::class,
            'regenerate-apikey' => RegenerateApikeyAction::class,
            'register' => RegisterAction::class,
            'reset-password-apikey' => ResetPasswordApikeyAction::class,
            'reset-password-recovery-key' => ResetPasswordRecoveryKeyAction::class,
            'slack-add' => SlackAddAction::class,
            'slack-delete' => SlackDeleteAction::class,
            'slack-suspend' => SlackSuspendAction::class,
            'slack-test' => SlackTestAction::class,
            'timezone' => TimezoneAction::class,
            'update-login-with-discord' => UpdateLoginWithDiscordAction::class,
            'update-login-with-google' => UpdateLoginWithGoogleAction::class,
            'update-login-with-twitter' => UpdateLoginWithTwitterAction::class,
        ];
    }
}
