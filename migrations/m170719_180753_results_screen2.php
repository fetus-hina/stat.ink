<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170719_180753_results_screen2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'ADD COLUMN [[kill_or_assist]] INTEGER',
            'ADD COLUMN [[special]] INTEGER',
        ]));
        $this->execute('ALTER TABLE {{battle_player2}} ' . implode(', ', [
            'ADD COLUMN [[kill_or_assist]] INTEGER',
            'ADD COLUMN [[special]] INTEGER',
        ]));

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'DROP COLUMN [[kill_or_assist]]',
            'DROP COLUMN [[special]]',
        ]));
        $this->execute('ALTER TABLE {{battle_player2}} ' . implode(', ', [
            'DROP COLUMN [[kill_or_assist]]',
            'DROP COLUMN [[special]]',
        ]));

        return true;
    }
}
