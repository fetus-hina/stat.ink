<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171219_120310_battle2_splatfest extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'ADD COLUMN [[my_team_fest_theme_id]] INTEGER NULL REFERENCES {{splatfest2_theme}}([[id]])',
            'ADD COLUMN [[his_team_fest_theme_id]] INTEGER NULL REFERENCES {{splatfest2_theme}}([[id]])',
        ]));

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle2}} ' . implode(', ', [
            'DROP COLUMN [[my_team_fest_theme_id]]',
            'DROP COLUMN [[his_team_fest_theme_id]]',
        ]));

        return true;
    }
}
