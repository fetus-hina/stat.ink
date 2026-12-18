<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180701_014131_explosher_id extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('weapon2', ['splatnet' => 3040], ['key' => 'explosher']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('weapon2', ['splatnet' => 3030], ['key' => 'explosher']);

        return true;
    }
}
