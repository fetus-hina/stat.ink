<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180312_085150_battle_player2_index extends Migration
{
    #[Override]
    public function up()
    {
        $this->createIndex('ix_battle_player2_battle_id', 'battle_player2', ['battle_id']);
        $this->execute('VACUUM ANALYZE {{battle_player2}}');

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropIndex('ix_battle_player2_battle_id', 'battle_player2');

        return true;
    }
}
