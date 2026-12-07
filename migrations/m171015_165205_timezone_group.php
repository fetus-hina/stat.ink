<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171015_165205_timezone_group extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('timezone_group', [
            'id' => $this->primaryKey(),
            'order' => $this->integer()->notNull()->unique(),
            'name' => $this->string()->notNull(),
        ]);
        $this->batchInsert('timezone_group', ['order', 'name'], [
            [ 10, 'East Asia' ],
            [ 20, 'Australia/Oceania' ],
            [ 30, 'Russia' ],
            [ 40, 'Europe' ],
            [ 50, 'North America' ],
            [ 60, 'Latin America' ],
            [ 999, 'Others' ],
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('timezone_group');

        return true;
    }
}
