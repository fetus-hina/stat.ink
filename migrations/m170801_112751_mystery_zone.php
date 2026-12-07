<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170801_112751_mystery_zone extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('{{map2}}', [
            'key' => 'mystery',
            'name' => 'Shifty Station',
            'short_name' => 'Shifty',
            'release_at' => '2017-08-04T15:00:00+09',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('{{map2}}', ['key' => 'mystery']);

        return true;
    }
}
