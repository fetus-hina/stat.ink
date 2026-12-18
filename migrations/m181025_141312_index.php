<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m181025_141312_index extends Migration
{
    #[Override]
    public function up()
    {
        $this->createIndex('ix_salmon_player2_work_id', 'salmon_player2', 'work_id');

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropIndex('ix_salmon_player2_work_id', 'salmon_player2');

        return true;
    }
}
