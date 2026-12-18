<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171202_102815_clownfish_basics extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'gear2',
            [
                'key' => 'clownfish_basics',
                'name' => 'Clownfish Basics',
            ],
            [
                'key' => 'clowfish_basics',
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'gear2',
            [
                'key' => 'clowfish_basics',
                'name' => 'Clowfish Basics',
            ],
            [
                'key' => 'clownfish_basics',
            ],
        );

        return true;
    }
}
