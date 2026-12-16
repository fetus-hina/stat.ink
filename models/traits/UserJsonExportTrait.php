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

use function file_exists;
use function filemtime;
use function filesize;

/**
 * Gives the exported JSON file of the Splatoon battles of the users
 *
 * @property-read bool $isUserJsonReady
 * @property-read int|false $userJsonLastUpdatedAt
 * @property-read string $userJsonPath
 */
#[InjectTo([User::class])]
trait UserJsonExportTrait
{
    public function getUserJsonPath(): string
    {
        return Yii::getAlias('@app/runtime/user-json') . '/' . $this->id . '.json.gz';
    }

    public function getIsUserJsonReady(): bool
    {
        return file_exists($this->getUserJsonPath()) && filesize($this->getUserJsonPath()) > 0;
    }

    public function getUserJsonLastUpdatedAt(): int|false
    {
        return filemtime($this->getUserJsonPath());
    }
}
