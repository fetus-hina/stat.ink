<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170822_091213_stage2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('map2', [
            'key' => 'manta',
            'name' => 'Manta Maria',
            'short_name' => 'Manta',
            'release_at' => '2017-08-26T00:00:00+09',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('map2', ['key' => 'manta']);

        return true;
    }
}
