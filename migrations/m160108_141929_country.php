<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160108_141929_country extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('country', [
            'id' => $this->primaryKey(),
            'key' => 'CHAR(2) NOT NULL UNIQUE',
            'name' => 'VARCHAR(32) NOT NULL',
        ]);
        $this->batchInsert('country', ['key', 'name'], [
            [ 'au', 'Australia' ],
            [ 'ca', 'Canada' ],
            [ 'eu', 'Europe' ], // OK, I know, It's not a country.
            [ 'jp', 'Japan' ],
            [ 'us', 'United States' ],
        ]);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('country');

        return true;
    }
}
