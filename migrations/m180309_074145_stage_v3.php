<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180309_074145_stage_v3 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('map2', ['key', 'name', 'short_name'], [
            ['shottsuru', 'Piranha Pit', 'Pit'],
            ['mongara', 'Camp Triggerfish', 'Camp'],
            ['sumeshi', 'Wahoo World', 'World'],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('map2', ['key' => ['shottsuru', 'mongara', 'sumeshi']]);

        return true;
    }
}
