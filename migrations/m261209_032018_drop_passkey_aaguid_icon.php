<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

/**
 * Drops the icons of the passkey providers
 *
 * The legacy community list, which gave the icons of many major providers, stops
 * giving them, and the page shows no icon any more.
 *
 * @see https://github.com/fetus-hina/stat.ink/issues/2235
 */
final class m261209_032018_drop_passkey_aaguid_icon extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->dropTable('{{%passkey_aaguid_icon}}');

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        // The icons are not restored: the next update fills what its source gives
        $this->createTable('{{%passkey_aaguid_icon}}', [
            'aaguid' =>
                'UUID NOT NULL REFERENCES {{%passkey_aaguid}}([[aaguid]]) ON DELETE CASCADE',
            'theme' => $this->string(8)->notNull()
                ->append("CHECK ([[theme]] IN ('light', 'dark'))"),
            'mime_type' => $this->string(32)->notNull(),
            'data' => $this->binary()->notNull(),
            'created_at' => $this->timestampTZ(0)->notNull(),
            'updated_at' => $this->timestampTZ(0)->notNull(),

            'PRIMARY KEY ([[aaguid]], [[theme]])',
        ]);

        return true;
    }
}
