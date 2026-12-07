<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\assets;

use Override;
use Yii;
use app\components\helpers\TypeHelper;
use yii\helpers\Json;
use yii\web\AssetBundle;
use yii\web\View;

use function hash;
use function preg_match;
use function sprintf;

final class NumberFormatAsset extends AssetBundle
{
    #[Override]
    public $sourcePath = '@app/resources/.compiled/stat.ink';
    #[Override]
    public $js = [];
    #[Override]
    public $css = [];

    #[Override]
    public function publish($am): void
    {
        parent::publish($am);

        $formatted = Yii::$app->formatter->asDecimal(1000.5, 1);
        if (preg_match('/^1(.)000(.)5$/', $formatted, $match) === 1) {
            $seps = [
                'decimal' => $match[2],
                'thousand' => $match[1],
            ];
        } else {
            $seps = [
                'decimal' => TypeHelper::nonEmptyStringOrNull(Yii::$app->formatter->decimalSeparator) ?? '.',
                'thousand' => TypeHelper::nonEmptyStringOrNull(Yii::$app->formatter->thousandSeparator) ?? ',',
            ];
        }

        Yii::$app->view->registerJs(
            sprintf('window.numberFormat = %s;', Json::encode($seps)),
            View::POS_HEAD,
            hash('md5', self::class),
        );
    }
}
