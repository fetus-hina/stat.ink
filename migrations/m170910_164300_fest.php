<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170910_164300_fest extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'ADD COLUMN [[fest_power]] DECIMAL(6, 1) NULL',
            'ADD COLUMN [[my_team_estimate_fest_power]] INTEGER NULL',
            'ADD COLUMN [[his_team_estimate_fest_power]] INTEGER NULL',
        ]));

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'DROP COLUMN [[fest_power]]',
            'DROP COLUMN [[my_team_estimate_fest_power]]',
            'DROP COLUMN [[his_team_estimate_fest_power]]',
        ]));

        return true;
    }
}
