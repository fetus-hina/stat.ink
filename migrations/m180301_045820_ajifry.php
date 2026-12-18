<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180301_045820_ajifry extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map2', ['splatnet' => 18], ['key' => 'ajifry']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map2', ['splatnet' => 16], ['key' => 'ajifry']); // wrong

        return true;
    }
}
