<?php

/**
 * @copyright Copyright (C) 2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\tests\unit\phpstan\data\ArrayHelperMap;

use yii\base\BaseObject;

/**
 * A property backed by a getter, for which BaseObject::__isset() is getKey() !== null
 *
 * @property-read string $key
 */
final class GetterObject extends BaseObject
{
    public int $id = 1;

    public function getKey(): string
    {
        return 'k';
    }
}
