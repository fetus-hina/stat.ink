<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180919_070333_tansanbomb extends Migration
{
    public function safeUp()
    {
        $this->insert('subweapon2', [
            'key' => 'tansanbomb',
            'name' => 'Fizzy Bomb',
        ]);
    }

    public function safeDown()
    {
        $this->delete('subweapon2', ['key' => 'tansanbomb']);
    }
}
