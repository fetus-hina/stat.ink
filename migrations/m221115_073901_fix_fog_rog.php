<?php

/**
 * @copyright Copyright (C) 2015-2022 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m221115_073901_fix_fog_rog extends Migration
{
    #[Override]
    public function vacuumTables(): array
    {
        return ['{{%salmon_event3}}'];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->update(
            '{{%salmon_event3}}',
            ['key' => 'fog'],
            ['key' => 'rog'],
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->update(
            '{{%salmon_event3}}',
            ['key' => 'rog'],
            ['key' => 'fog'],
        );

        return true;
    }
}
