<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171106_171939_gear2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'gear2',
            ['key' => 'painters_mask', 'splatnet' => 8004],
            ['key' => 'painter_s_mask'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'gear2',
            ['key' => 'painter_s_mask', 'splatnet' => null],
            ['key' => 'painters_mask'],
        );

        return true;
    }
}
