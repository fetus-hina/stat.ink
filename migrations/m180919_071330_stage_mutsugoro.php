<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180919_071330_stage_mutsugoro extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('map2', [
            'key' => 'mutsugoro',
            'name' => 'ムツゴ楼',
            'short_name' => 'ムツゴ楼',
            'area' => null,
            'splatnet' => null,
            'release_at' => null,
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('map2', [
            'key' => 'mutsugoro',
        ]);

        return true;
    }
}
