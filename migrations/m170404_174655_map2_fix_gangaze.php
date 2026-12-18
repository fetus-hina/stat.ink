<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170404_174655_map2_fix_gangaze extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'map2',
            [
                'name' => 'Starfish Mainstage',
                'short_name' => 'Mainstage',
            ],
            [
                'key' => 'gangaze',
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'map2',
            [
                'name' => 'Diadema Amphitheater',
                'short_name' => 'Amphitheater',
            ],
            [
                'key' => 'gangaze',
            ],
        );

        return true;
    }
}
