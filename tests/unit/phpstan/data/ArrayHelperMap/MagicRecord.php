<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

use yii\db\ActiveRecord;

/**
 * Attributes, for which BaseActiveRecord::__isset() is __get() !== null
 *
 * @property int $id
 * @property string $key
 * @property string|null $name
 */
final class MagicRecord extends ActiveRecord
{
}
