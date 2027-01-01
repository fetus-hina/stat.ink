<?php

/**
 * @copyright Copyright (C) 2015-2027 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\controllers;

use Override;
use app\actions\site\ApiAction;
use app\actions\site\IndexAction;
use app\actions\site\LicenseAction;
use app\actions\site\RobotsAction;
use app\actions\site\SimpleAction;
use app\actions\site\StartAction;
use app\components\web\AssetPublishAction;
use app\components\web\Controller;
use jp3cki\yii2\flot\FlotAsset;
use jp3cki\yii2\flot\FlotPieAsset;
use jp3cki\yii2\flot\FlotResizeAsset;
use jp3cki\yii2\flot\FlotStackAsset;
use jp3cki\yii2\flot\FlotSymbolAsset;
use jp3cki\yii2\flot\FlotTimeAsset;
use statink\yii2\anonymizer\AnonymizerAsset;
use statink\yii2\sortableTable\SortableTableAsset;
use statink\yii2\twitter\webintents\TwitterWebIntentsAsset;
use yii\bootstrap\BootstrapAsset;
use yii\bootstrap\BootstrapPluginAsset;
use yii\filters\AccessControl;
use yii\web\ErrorAction;
use yii\web\JqueryAsset;
use yii\web\YiiAsset;

final class SiteController extends Controller
{
    #[Override]
    public function behaviors(): array
    {
        return [
            [
                'class' => AccessControl::class,
                'only' => ['asset-publish'],
                'rules' => [
                    [
                        'ips' => ['127.*', '::1'],
                        'allow' => true,
                    ],
                ],
            ],
        ];
    }

    #[Override]
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
                'view' => 'error',
            ],
            'api' => ApiAction::class,
            'asset-publish' => [
                'class' => AssetPublishAction::class,
                'classes' => [
                    AnonymizerAsset::class,
                    BootstrapAsset::class,
                    BootstrapPluginAsset::class,
                    FlotAsset::class,
                    FlotPieAsset::class,
                    FlotResizeAsset::class,
                    FlotStackAsset::class,
                    FlotSymbolAsset::class,
                    FlotTimeAsset::class,
                    JqueryAsset::class,
                    SortableTableAsset::class,
                    TwitterWebIntentsAsset::class,
                    YiiAsset::class,
                ],
            ],
            'index' => IndexAction::class,
            'license' => LicenseAction::class,
            'privacy' => [
                'class' => SimpleAction::class,
                'view' => 'privacy',
            ],
            'robots' => RobotsAction::class,
            'start' => StartAction::class,
            'kamiup' => [
                'class' => SimpleAction::class,
                'view' => 'kamiup',
            ],
            'faq' => [
                'class' => SimpleAction::class,
                'view' => 'faq',
            ],
            'color' => [
                'class' => SimpleAction::class,
                'view' => 'color',
            ],
            'translate' => [
                'class' => SimpleAction::class,
                'view' => 'translate',
            ],
        ];
    }
}
