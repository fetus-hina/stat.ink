<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180111_155313_devon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map2', ['splatnet' => 12], ['key' => 'devon']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map2', ['splatnet' => null], ['key' => 'devon']);

        return true;
    }
}
