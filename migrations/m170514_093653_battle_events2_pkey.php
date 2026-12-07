<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170514_093653_battle_events2_pkey extends Migration
{
    #[Override]
    public function up()
    {
        $this->addPrimaryKey('pk_battle_events2', 'battle_events2', 'id');

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropPrimaryKey('pk_battle_events2', 'battle_events2');

        return true;
    }
}
