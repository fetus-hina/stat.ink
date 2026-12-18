<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171125_044237_id_for_makomart extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'map2',
            ['splatnet' => 13],
            ['key' => 'zatou'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'map2',
            ['splatnet' => null],
            ['key' => 'zatou'],
        );

        return true;
    }
}
