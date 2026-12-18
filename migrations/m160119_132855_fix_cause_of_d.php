<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160119_132855_fix_cause_of_d extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('death_reason', ['name' => 'Bamboozler 14 Mk I'], ['key' => 'bamboo14mk1']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('death_reason', ['name' => 'Bamboozler 14 MK I'], ['key' => 'bamboo14mk1']);

        return true;
    }
}
