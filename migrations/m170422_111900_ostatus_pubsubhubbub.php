<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170422_111900_ostatus_pubsubhubbub extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('ostatus_pubsubhubbub', [
            'id' => $this->primaryKey(),
            'topic' => $this->pkRef('user'),
            'callback' => $this->string(255)->notNull(),
            'lease_until' => $this->timestampTZ(),
            'secret' => $this->string(200),
            'created_at' => $this->timestampTZ()->notNull(),
            'updated_at' => $this->timestampTZ()->notNull(),
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('ostatus_pubsubhubbub');

        return true;
    }
}
