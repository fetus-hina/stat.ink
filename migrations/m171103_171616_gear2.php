<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171103_171616_gear2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('gear2', [
            'id' => $this->primaryKey(),
            'key' => $this->apiKey(32),
            'type_id' => $this->pkRef('gear_type'),
            'brand_id' => $this->pkRef('brand2'),
            'name' => $this->string(32)->notNull(),
            'ability_id' => $this->pkRef('ability2')->null(),
            'splatnet' => $this->integer()->unique()->null(),
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('gear2');

        return true;
    }
}
