<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170707_122145_special2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('special2', ['key', 'name'], [
            ['sphere', 'Baller'],
            ['pitcher', 'Bubble Blower'],
            ['armor', 'Ink Armor'],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('special2', [
            'key' => [
                'sphere',
                'pitcher',
                'armor',
            ],
        ]);

        return true;
    }
}
