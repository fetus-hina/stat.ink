<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use RuntimeException;
use Yii;
use app\attributes\InjectTo;
use app\models\HttpUserAgent;
use yii\web\Request as WebRequest;

use function mb_convert_encoding;
use function preg_last_error_msg;
use function preg_replace;
use function trim;

/**
 * Implements what gii does not generate for HttpUserAgent
 */
#[InjectTo([HttpUserAgent::class])]
trait HttpUserAgentTrait
{
    public static function findOrCreate(?string $ua = null): ?self
    {
        if ($ua === null) {
            $request = Yii::$app->request;
            $ua = $request instanceof WebRequest ? ($request->userAgent ?? '') : '';
        }

        $ua = (string)mb_convert_encoding($ua, 'UTF-8', 'UTF-8');
        $ua = preg_replace('/[^\x20-\x7e]+/', ' ', $ua) ?? throw new RuntimeException(preg_last_error_msg());
        $ua = preg_replace('/\s+/', ' ', $ua);
        $ua = trim((string)$ua);
        if ($ua === '') {
            return null;
        }

        return Yii::$app->db->transactionEx(static function () use ($ua): ?self {
            if (($model = static::findOne(['user_agent' => $ua])) !== null) {
                return $model;
            }

            $model = Yii::createObject([
                'class' => static::class,
                'user_agent' => $ua,
            ]);
            return $model->save() ? $model : null;
        });
    }
}
