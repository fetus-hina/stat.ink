<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180731_075129_update_stages extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map2', ['release_at' => '2018-08-01T00:00:00+00:00'], ['key' => 'anchovy']);
        $this->update('map2', ['area' => 2858], ['key' => 'sumeshi']);
        $this->update('map2', ['area' => 2405], ['key' => 'otoro']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map2', ['release_at' => null], ['key' => 'anchovy']);
        $this->update('map2', ['area' => null], ['key' => ['sumeshi', 'otoro']]);

        return true;
    }
}
