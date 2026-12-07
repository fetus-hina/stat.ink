<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m150923_125000_rank extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('rank', [
            'id' => $this->primaryKey(),
            'key' => $this->string(16)->notNull()->unique(),
            'name' => $this->string(16)->notNull()->unique(),
        ]);
        $this->batchInsert('rank', ['key', 'name'], [
            [ 'c-', 'C-' ],
            [ 'c', 'C' ],
            [ 'c+', 'C+' ],
            [ 'b-', 'B-' ],
            [ 'b', 'B' ],
            [ 'b+', 'B+' ],
            [ 'a-', 'A-' ],
            [ 'a', 'A' ],
            [ 'a+', 'A+' ],
            [ 's', 'S' ],
            [ 's+', 'S+' ],
        ]);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('rank');

        return true;
    }
}
