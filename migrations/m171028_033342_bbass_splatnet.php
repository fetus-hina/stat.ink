<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171028_033342_bbass_splatnet extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'map2',
            ['splatnet' => 11],
            ['key' => 'bbass'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'map2',
            ['splatnet' => null],
            ['key' => 'bbass'],
        );

        return true;
    }
}
