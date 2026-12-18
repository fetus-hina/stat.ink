<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170720_084422_splatoon2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('splatoon_version2', [
            'tag' => '1.0.0',
            'name' => '1.0.0',
            'released_at' => '2017-07-20 18:00:00+09',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('splatoon_version2', ['tag' => '1.0.0']);

        return true;
    }
}
