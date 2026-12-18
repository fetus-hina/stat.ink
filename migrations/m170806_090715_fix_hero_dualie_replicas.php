<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170806_090715_fix_hero_dualie_replicas extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'weapon2',
            ['name' => 'Hero Dualie Replicas'],
            ['key' => 'heromaneuver_replica'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'weapon2',
            ['name' => 'Hero Dualies Replica'],
            ['key' => 'heromaneuver_replica'],
        );

        return true;
    }
}
