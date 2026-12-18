<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\YiiParamsAccess;

use Yii;
use yii\base\Application;
use yii\web\Application as WebApplication;

function read(Application $app, WebApplication $webApp, Settings $settings): void
{
    $a = Yii::$app->params;
    $b = Yii::$app->params['notifyEmail'] ?? null;
    $c = $app->params;
    $d = $webApp->params;

    // Not an application
    $e = $settings->params;
}

function write(): void
{
    Yii::$app->params = [];
}

final class Settings
{
    /**
     * @var array<string, mixed>
     */
    public array $params = [];
}

final class AllowedReader
{
    /**
     * @return array<mixed>
     */
    public static function params(): array
    {
        return Yii::$app->params;
    }
}
