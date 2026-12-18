<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170910_100433_gachi extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'ADD COLUMN [[estimate_gachi_power]] INTEGER NULL',
            'ADD COLUMN [[league_point]] DECIMAL(6, 1) NULL', // maybe (5, 1)
            'ADD COLUMN [[my_team_estimate_league_point]] INTEGER NULL',
            'ADD COLUMN [[his_team_estimate_league_point]] INTEGER NULL',
        ]));

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'DROP COLUMN [[estimate_gachi_power]]',
            'DROP COLUMN [[league_point]]',
            'DROP COLUMN [[my_team_estimate_league_point]]',
            'DROP COLUMN [[his_team_estimate_league_point]]',
        ]));

        return true;
    }
}
