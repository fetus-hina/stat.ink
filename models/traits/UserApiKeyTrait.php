<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Override;
use app\attributes\InjectTo;
use app\components\helpers\TypeHelper;
use app\models\User;
use yii\db\ActiveRecord;

use function base64_encode;
use function random_bytes;
use function rtrim;
use function strtr;

/**
 * Issues the API keys of the users
 */
#[InjectTo([User::class])]
trait UserApiKeyTrait
{
    #[Override]
    public function init(): void
    {
        parent::init();
        $this->on(ActiveRecord::EVENT_BEFORE_VALIDATE, function ($event): void {
            if (TypeHelper::isBlank($this->api_key)) {
                $this->api_key = self::generateNewApiKey();
            }
        });
    }

    public static function generateNewApiKey(): string
    {
        while (true) {
            $key = random_bytes(256 / 8);
            $key = rtrim(base64_encode($key), '=');
            $key = strtr($key, '+/', '_-');
            if (!self::find()->where(['[[api_key]]' => $key])->exists()) {
                return $key;
            }
        }
    }
}
