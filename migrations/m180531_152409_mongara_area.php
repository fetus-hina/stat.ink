<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180531_152409_mongara_area extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map2', ['area' => 2338], ['key' => 'mongara']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map2', ['area' => null], ['key' => 'mongara']);

        return true;
    }
}
