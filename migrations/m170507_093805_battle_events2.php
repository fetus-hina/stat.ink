<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170507_093805_battle_events2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('battle_events2', [
            'id' => $this->bigPkRef('battle2'),
            'events' => $this->text()->notNull(),
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('battle_events2');

        return true;
    }
}
