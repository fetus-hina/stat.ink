<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160912_123842_events extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('event', [
            'id' => $this->primaryKey(),
            'date' => 'TIMESTAMP(0) WITH TIME ZONE NOT NULL',
            'name' => $this->string(64)->notNull(),
            'icon' => $this->string(32)->notNull(),
        ]);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('event');

        return true;
    }
}
