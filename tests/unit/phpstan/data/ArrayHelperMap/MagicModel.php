<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

use yii\base\Model;

/**
 * Magic properties without getters, for which Component::__isset() is false
 *
 * @property int $id
 * @property string $key
 * @property string|null $name
 */
final class MagicModel extends Model
{
}
