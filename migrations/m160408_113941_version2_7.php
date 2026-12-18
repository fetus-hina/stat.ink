<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160408_113941_version2_7 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('splatoon_version', ['tag', 'name', 'released_at'], [
            [ '2.7.0', '2.7.0', '2016-04-13T10:00:00+09:00' ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('splatoon_version', ['tag' => '2.7.0']);

        return true;
    }
}
