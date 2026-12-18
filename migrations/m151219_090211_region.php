<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151219_090211_region extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('region', [
            'id' => $this->primaryKey(),
            'key' => 'CHAR(2) NOT NULL UNIQUE',
            'name' => 'VARCHAR(64) NOT NULL',
        ]);
        $this->batchInsert('region', ['key', 'name'], [
            [ 'jp', 'Japan' ],
            [ 'eu', 'Europe/Oceania' ],
            [ 'na', 'North America' ],
        ]);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('region');

        return true;
    }
}
