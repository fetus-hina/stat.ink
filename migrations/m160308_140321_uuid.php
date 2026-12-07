<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160308_140321_uuid extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle}} ' . implode(', ', [
            'ADD COLUMN [[client_uuid]] VARCHAR(64) NULL',
        ]));
        $this->createIndex('ix_battle_client_uuid', 'battle', ['user_id', 'client_uuid']);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropIndex('ix_battle_client_uuid', 'battle');
        $this->execute('ALTER TABLE {{battle}} ' . implode(', ', [
            'DROP COLUMN [[client_uuid]]',
        ]));

        return true;
    }
}
