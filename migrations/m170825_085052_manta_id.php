<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170825_085052_manta_id extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map2', ['splatnet' => 6], ['key' => 'manta']);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map2', ['splatnet' => null], ['key' => 'manta']);

        return true;
    }
}
