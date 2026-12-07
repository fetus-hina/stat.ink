<?php

/**
 * @copyright Copyright (C) 2015-2021 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m210124_195729_region2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->createTable('region2', [
            'id' => $this->primaryKey(),
            'key' => $this->char(2)->notNull()->unique(),
            'name' => $this->string(63)->notNull(),
        ]);
        $this->batchInsert('region2', ['key', 'name'], [
            ['jp', 'Japan'],
            ['eu', 'Europe'],
            ['na', 'North America/Oceania'],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->dropTable('region2');

        return true;
    }
}
