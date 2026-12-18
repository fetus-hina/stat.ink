<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170924_130425_rapid_elite_splatnet extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('weapon2', ['splatnet' => 250], ['key' => 'rapid_elite']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('weapon2', ['splatnet' => null], ['key' => 'rapid_elite']);

        return true;
    }
}
