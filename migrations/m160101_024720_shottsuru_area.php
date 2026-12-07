<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160101_024720_shottsuru_area extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map', [
            'area' => 3127,
            'release_at' => '2015-12-29T11:00:00+09:00',
        ], [
            'key' => 'shottsuru',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map', [
            'area' => null,
            'release_at' => null,
        ], [
            'key' => 'shottsuru',
        ]);

        return true;
    }
}
