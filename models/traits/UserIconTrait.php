<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models\traits;

use Yii;
use app\attributes\InjectTo;
use app\models\User;
use yii\helpers\Url;

use function hash_hmac;
use function rawurlencode;
use function sprintf;
use function substr;

/**
 * Gives the icons of the users, the uploaded ones or the generated identicons
 *
 * @property-read string $identiconHash
 * @property-read string $jdenticonPngUrl
 * @property-read string $jdenticonUrl
 * @property-read string $iconUrl
 */
#[InjectTo([User::class])]
trait UserIconTrait
{
    public function getIdenticonHash(): string
    {
        return substr(
            hash_hmac(
                'sha256',
                sprintf('uid=%08d', $this->id),
                Url::to(['site/index'], true),
            ),
            0,
            32,
        );
    }

    public function getJdenticonPngUrl(): string
    {
        return $this->getJdenticonUrl('png');
    }

    public function getJdenticonUrl(string $ext = 'svg'): string
    {
        return Url::to(
            Yii::getAlias('@jdenticon') . '/' . rawurlencode($this->identiconHash) . '.svg',
            true,
        );
    }

    public function getIconUrl(string $ext = 'svg'): string
    {
        return $this->userIcon !== null
            ? $this->userIcon->url
            : $this->getJdenticonUrl($ext);
    }
}
