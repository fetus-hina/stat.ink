<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m200823_190217_inksplode extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'death_reason',
            ['name' => 'Rainmaker Inksplosion'],
            ['key' => 'hoko_inksplode'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'death_reason',
            ['name' => 'Rainmaker Inksplode'],
            ['key' => 'hoko_inksplode'],
        );

        return true;
    }
}
