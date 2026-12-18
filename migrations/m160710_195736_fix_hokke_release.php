<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160710_195736_fix_hokke_release extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'map',
            ['release_at' => '2015-06-02 11:00:00+09'],
            ['key' => 'hokke'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'map',
            ['release_at' => '2015-05-28 00:00:00+09'],
            ['key' => 'hokke'],
        );

        return true;
    }
}
