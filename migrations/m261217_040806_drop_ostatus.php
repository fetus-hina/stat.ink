<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

/**
 * Drops the tables of OStatus
 *
 * The OStatus features were removed in 2024 ("Remove OStatus-related features"), and nothing reads or writes the
 * tables since.
 */
final class m261217_040806_drop_ostatus extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->dropTables([
            '{{%ostatus_pubsubhubbub}}',
            '{{%ostatus_rsa}}',
        ]);

        return true;
    }

    /**
     * Creates the tables again, empty, as m170417_070342_ostatus_rsa and m170422_111900_ostatus_pubsubhubbub did
     *
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->createTable('{{%ostatus_rsa}}', [
            'user_id' => $this->primaryKey()->append('REFERENCES {{%user}}([[id]])'),
            'bits' => $this->integer()->notNull(),
            'privkey' => $this->text()->notNull(),
            'pubkey' => $this->text()->notNull(),
            'modulus' => $this->text()->notNull(),
            'exponent' => $this->string(8)->notNull(),
            'created_at' => $this->timestampTZ()->notNull(),
            'updated_at' => $this->timestampTZ()->notNull(),
        ]);

        $this->createTable('{{%ostatus_pubsubhubbub}}', [
            'id' => $this->primaryKey(),
            'topic' => $this->pkRef('{{%user}}'),
            'callback' => $this->string(255)->notNull(),
            'lease_until' => $this->timestampTZ(),
            'secret' => $this->string(200),
            'created_at' => $this->timestampTZ()->notNull(),
            'updated_at' => $this->timestampTZ()->notNull(),
        ]);

        return true;
    }
}
