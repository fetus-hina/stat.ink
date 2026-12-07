<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160609_092951_ikalog_version_2016060801 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('ikalog_requirement', [
            'from' => '2016-06-09 00:55:08+09:00',
            'version_date' => '2016-06-08_01',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('ikalog_requirement', ['from' => '2016-06-09 00:55:08+09:00']);

        return true;
    }
}
