<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170820_150630_stat_agent_user2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('stat_agent_user2', [
            'id' => $this->primaryKey(),
            'agent' => 'VARCHAR(64) NOT NULL',
            'date' => 'DATE NOT NULL',
            'battle_count' => 'BIGINT NOT NULL',
            'user_count' => 'BIGINT NOT NULL',
            'UNIQUE ([[agent]], [[date]])',
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('stat_agent_user2');

        return true;
    }
}
