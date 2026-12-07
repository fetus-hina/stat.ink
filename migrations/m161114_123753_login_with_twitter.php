<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m161114_123753_login_with_twitter extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('login_with_twitter', [
            'user_id' => 'INTEGER NOT NULL PRIMARY KEY REFERENCES {{user}}([[id]]) ON DELETE CASCADE',
            'twitter_id' => 'BIGINT NOT NULL UNIQUE', // integer id
            'screen_name' => 'VARCHAR(15) NOT NULL', // just a hint. may duplicate.
            'name' => 'VARCHAR(32) NOT NULL', // just a hint.
        ]);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('login_with_twitter');

        return true;
    }
}
