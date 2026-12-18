<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

/**
 * Drops the old tables of the Eggstra Work distribution
 *
 * They have been replaced by stat_eggstra_work_distrib_user_abstract3 and
 * stat_eggstra_work_distrib_user_histogram3 (m240610_100425_eggstra_histogram_renew),
 * and nothing reads or writes them since.
 */
final class m261216_182553_drop_old_eggstra_work_distrib extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->dropTables([
            '{{%stat_eggstra_work_distrib_abstract3}}',
            '{{%stat_eggstra_work_distrib3}}',
        ]);

        return true;
    }

    /**
     * Creates the tables again, empty, as m230410_032051_eggstra_stats did
     *
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->createTable('{{%stat_eggstra_work_distrib3}}', [
            'schedule_id' => $this->pkRef('{{%salmon_schedule3}}')->notNull(),
            'golden_egg' => $this->integer()->notNull(),
            'users' => $this->bigInteger()->notNull(),

            'PRIMARY KEY ([[schedule_id]], [[golden_egg]])',
        ]);

        $this->createTable('{{%stat_eggstra_work_distrib_abstract3}}', [
            'schedule_id' => $this->pkRef('{{%salmon_schedule3}}')->notNull(),
            'users' => $this->bigInteger()->notNull(),
            'average' => $this->float()->notNull(),
            'stddev' => $this->float()->null(),
            'min' => $this->integer()->null(),
            'q1' => $this->integer()->null(),
            'median' => $this->integer()->null(),
            'q3' => $this->integer()->null(),
            'max' => $this->integer()->null(),
            'top_5_pct' => $this->integer()->null(),
            'top_20_pct' => $this->integer()->null(),

            'PRIMARY KEY ([[schedule_id]])',
        ]);

        return true;
    }
}
