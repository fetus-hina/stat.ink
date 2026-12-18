<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160121_084338_anchovy extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map', ['release_at' => '2016-01-22 11:00:00+09'], ['key' => 'anchovy']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map', ['release_at' => null], ['key' => 'anchovy']);

        return true;
    }
}
