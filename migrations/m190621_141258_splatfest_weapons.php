<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m190621_141258_splatfest_weapons extends Migration
{
    #[Override]
    public function safeUp()
    {
        $type = $this->key2id('death_reason_type2', 'gadget');

        $this->batchInsert('death_reason2', ['key', 'name', 'type_id', 'weapon_id'], [
            ['senpaicannon', 'Senpai Cannon', $type, null],
            ['iidabomb', 'Marina Bomb', $type, null],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason2', ['key' => ['senpaicannon', 'iidabomb']]);

        return true;
    }
}
