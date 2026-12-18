<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170807_102118_fix_hero_brush extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'weapon2',
            ['name' => 'Herobrush Replica'],
            ['key' => 'herobrush_replica'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'weapon2',
            ['name' => 'Hero Brush Replica'],
            ['key' => 'herobrush_replica'],
        );

        return true;
    }
}
