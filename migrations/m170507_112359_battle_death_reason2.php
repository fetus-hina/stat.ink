<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170507_112359_battle_death_reason2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('battle_death_reason2', [
            'battle_id' => $this->pkRef('battle2'),
            'reason_id' => $this->pkRef('death_reason2'),
            'count' => $this->integer()->notNull(),
            'PRIMARY KEY([[battle_id]], [[reason_id]])',
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('battle_death_reason2');

        return true;
    }
}
