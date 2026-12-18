<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m181105_080301_intern extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('salmon_title2', ['splatnet' => null], ['key' => 'intern']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('salmon_title2', ['splatnet' => 0], ['key' => 'intern']);

        return true;
    }
}
