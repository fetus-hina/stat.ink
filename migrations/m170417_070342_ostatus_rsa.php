<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170417_070342_ostatus_rsa extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('ostatus_rsa', [
            'user_id' => $this->primaryKey()->append('REFERENCES {{user}}([[id]])'),
            'bits' => $this->integer()->notNull(),
            'privkey' => $this->text()->notNull(),
            'pubkey' => $this->text()->notNull(),
            'modulus' => $this->text()->notNull(),
            'exponent' => $this->string(8)->notNull(),
            'created_at' => $this->timestampTZ()->notNull(),
            'updated_at' => $this->timestampTZ()->notNull(),
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('ostatus_rsa');

        return true;
    }
}
