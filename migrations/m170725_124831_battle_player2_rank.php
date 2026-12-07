<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170725_124831_battle_player2_rank extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute(
            'ALTER TABLE {{battle_player2}} ' .
            'ADD COLUMN [[rank_id]] INTEGER REFERENCES {{rank2}}([[id]])',
        );

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle_player2}} DROP COLUMN [[rank_id]]');

        return true;
    }
}
