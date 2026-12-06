<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use Yii;
use app\components\widgets\BattleSummaryDialog;
use jp3cki\yii2\flot\FlotAsset;
use jp3cki\yii2\flot\FlotSymbolAsset;
use yii\bootstrap\BootstrapAsset;
use yii\bootstrap\BootstrapPluginAsset;
use yii\helpers\Json;
use yii\web\AssetBundle;
use yii\web\JqueryAsset;
use yii\web\View;

use function vsprintf;

final class BattleSummaryDialogAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [
        'battle-summary-dialog.js',
    ];
    #[Override]
    public $depends = [
        AppAsset::class,
        BootstrapAsset::class,
        BootstrapPluginAsset::class,
        FlotAsset::class,
        FlotSymbolAsset::class,
        JqueryAsset::class,
    ];

    #[Override]
    public function init(): void
    {
        parent::init();

        Yii::$app->view->on(View::EVENT_END_BODY, static function ($event): void {
            $dialog = BattleSummaryDialog::begin();
            BattleSummaryDialog::end();

            Yii::$app->view->registerJs(vsprintf('jQuery(%s).battleSummaryDialog(%s)', [
                Json::encode('#' . $dialog->id),
                Json::encode('.summary-box-plot[data-stats]'),
            ]));
        });
    }
}
