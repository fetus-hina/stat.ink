<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170820_173230_stat_entire_user2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('stat_entire_user2', [
            'date' => 'DATE NOT NULL PRIMARY KEY',
            'battle_count' => 'BIGINT NOT NULL',
            'user_count' => 'BIGINT NOT NULL',
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('stat_entire_user2');

        return true;
    }
}
