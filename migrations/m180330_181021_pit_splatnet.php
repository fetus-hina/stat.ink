<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180330_181021_pit_splatnet extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'map2',
            [
                'splatnet' => 17,
                'release_at' => '2018-03-31T11:00:00+09',
            ],
            ['key' => 'shottsuru'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'map2',
            [
                'splatnet' => null,
                'release_at' => null,
            ],
            ['key' => 'shottsuru'],
        );

        return true;
    }
}
