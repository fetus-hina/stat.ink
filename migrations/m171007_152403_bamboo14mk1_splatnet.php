<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171007_152403_bamboo14mk1_splatnet extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('weapon2', ['splatnet' => 2050], ['key' => 'bamboo14mk1']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('weapon2', ['splatnet' => null], ['key' => 'bamboo14mk1']);

        return true;
    }
}
