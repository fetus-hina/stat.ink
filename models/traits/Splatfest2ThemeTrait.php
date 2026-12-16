<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\Splatfest2Theme;

use function microtime;
use function usleep;

/**
 * Implements what gii does not generate for Splatfest2Theme
 */
#[InjectTo([Splatfest2Theme::class])]
trait Splatfest2ThemeTrait
{
    public static function findOrCreate(string $name): ?self
    {
        if (($model = static::findOne(['name' => $name])) !== null) {
            return $model;
        }
        if (!self::lockForFindOrCreate()) {
            return null;
        }
        try {
            // maybe created in another process while getting a lock
            if (($model = static::findOne(['name' => $name])) !== null) {
                return $model;
            }

            $model = Yii::createObject([
                'class' => static::class,
                'name' => $name,
            ]);
            if (!$model->save()) {
                // WTF
                return null;
            }
            return $model;
        } finally {
            self::freeForFindOrCreate();
        }
    }

    private static function lockForFindOrCreate(): bool
    {
        $timeout = microtime(true) + 30.0;
        while (microtime(true) <= $timeout) {
            if (Yii::$app->pgMutex->acquire(self::class)) {
                return true;
            }
            usleep(1);
        }
        return false;
    }

    private static function freeForFindOrCreate(): void
    {
        Yii::$app->pgMutex->release(self::class);
    }
}
