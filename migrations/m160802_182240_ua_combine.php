<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160802_182240_ua_combine extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('agent_group', [
            'id' => $this->primaryKey(),
            'name' => $this->string(64)->notNull(),
        ]);

        $this->createTable('agent_group_map', [
            'group_id' => $this->integer()->notNull(),
            'agent_name' => $this->string(64)->notNull(),
        ]);
        $this->addPrimaryKey('pk_agent_group_map', 'agent_group_map', ['group_id', 'agent_name']);
        $this->addForeignKey('fk_agent_group_map_1', 'agent_group_map', 'group_id', 'agent_group', 'id');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('agent_group_map');
        $this->dropTable('agent_group');

        return true;
    }
}
