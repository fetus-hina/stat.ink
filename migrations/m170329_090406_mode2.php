<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170329_090406_mode2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('mode2', [
            'id' => $this->primaryKey(),
            'key' => $this->apiKey(),
            'name' => $this->string(32)->notNull()->unique(),
        ]);
        $this->insert('mode2', [
            'key' => 'regular',
            'name' => 'Regular Battle',
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('mode2');

        return true;
    }
}
