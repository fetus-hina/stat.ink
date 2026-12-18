<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171026_121218_bbass extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('map2', [
            'key' => 'bbass',
            'name' => 'Blackbelly Skatepark',
            'short_name' => 'Skatepark',
            'splatnet' => null,
            'release_at' => '2017-10-28T11:00:00+09:00',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('map2', ['key' => 'bbass']);

        return true;
    }
}
