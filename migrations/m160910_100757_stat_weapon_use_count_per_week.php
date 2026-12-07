<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160910_100757_stat_weapon_use_count_per_week extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->execute('CREATE TABLE {{stat_weapon_use_count_per_week}} (' . implode(', ', [
            '[[isoyear]] INTEGER NOT NULL',
            '[[isoweek]] INTEGER NOT NULL',
            '[[rule_id]] INTEGER NOT NULL REFERENCES {{rule}}([[id]])',
            '[[weapon_id]] INTEGER NOT NULL REFERENCES {{weapon}}([[id]])',
            '[[battles]] BIGINT NOT NULL',
            '[[wins]] BIGINT NOT NULL',
            'PRIMARY KEY ( [[isoyear]], [[isoweek]], [[rule_id]], [[weapon_id]] )',
        ]) . ')');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('stat_weapon_use_count_per_week');

        return true;
    }
}
