<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\components\widgets;

use Override;
use Yii;
use app\assets\BrowserIconWidgetAsset;
use app\assets\BrowserLogosAsset;
use yii\helpers\Json;

use function array_merge;
use function preg_replace;
use function sprintf;

final class BrowserIconWidget extends BaseUAIconWidget
{
    /**
     * @param array<string, mixed> $options
     */
    #[Override]
    protected function registerTrigger(string $id, array $options): void
    {
        BrowserIconWidgetAsset::register($this->view);
        $logos = BrowserLogosAsset::register($this->view);
        $am = Yii::$app->getAssetManager();
        $this->view->registerJs(sprintf(
            '$("#%s").browserIconWidget(%s)',
            $id,
            Json::encode(array_merge($options, [
                // get base-url and remove timestamp query
                'logos' => preg_replace(
                    '!/XXXXXXXX.*$!',
                    '/',
                    $am->getAssetUrl($logos, 'XXXXXXXX'),
                ),
            ])),
        ));
    }
}
