<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171006_081850_engawa_splatnet extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map2', [
            'splatnet' => 9,
            'release_at' => '2017-10-06T23:00:00+09:00',
        ], ['key' => 'engawa']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map2', [
            'splatnet' => null,
            'release_at' => null,
        ], ['key' => 'engawa']);

        return true;
    }
}
