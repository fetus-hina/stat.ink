<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Throwable;
use Yii;
use app\attributes\InjectTo;
use app\components\helpers\CriticalSection;
use app\models\TeamNickname2;

use function mb_substr;
use function trim;

/**
 * Implements what gii does not generate for TeamNickname2
 */
#[InjectTo([TeamNickname2::class])]
trait TeamNickname2Trait
{
    public static function findOrCreate(string $name): ?self
    {
        $name = mb_substr(trim($name), 0, 128, 'UTF-8');

        if (($model = static::findOne(['name' => $name])) !== null) {
            return $model;
        }

        try {
            $lock = Yii::createObject([
                'class' => CriticalSection::class,
                'name' => self::class,
                'timeout' => 0,
                'mutex' => Yii::$app->pgMutex,
            ])->enter();
            try {
                if (($model = static::findOne(['name' => $name])) !== null) {
                    return $model;
                }

                $model = Yii::createObject([
                    'class' => static::class,
                    'name' => $name,
                ]);
                if ($model->save()) {
                    return $model;
                }
            } finally {
                unset($lock);
            }
        } catch (Throwable $e) {
        }

        return null;
    }
}
