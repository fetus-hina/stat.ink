<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160419_133036_battle_edit_history extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('battle_edit_history', [
            'id' => $this->bigPrimaryKey(),
            'battle_id' => $this->bigInteger()->notNull(),
            'diff' => $this->text()->notNull(),
            'at' => 'TIMESTAMP(0) WITH TIME ZONE',
        ]);
        $this->createIndex('ix_battle_edit_history_1', 'battle_edit_history', 'battle_id');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('battle_edit_history');

        return true;
    }
}
