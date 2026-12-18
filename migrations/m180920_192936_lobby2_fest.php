<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180920_192936_lobby2_fest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('lobby2', [
            'key' => 'fest_normal',
            'name' => 'Splatfest (Normal)',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('lobby2', ['key' => 'fest_normal']);

        return true;
    }
}
