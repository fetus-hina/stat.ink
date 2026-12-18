<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180423_184707_rank_x extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('rank_group2', [
            'rank' => 50,
            'key' => 'x',
            'name' => 'X zone',
        ]);
        $groupId = $this->key2id('rank_group2', 'x');
        $this->insert('rank2', [
            'group_id' => $groupId,
            'rank' => 50,
            'key' => 'x',
            'name' => 'X',
            'int_base' => 1010,
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('rank2', ['key' => 'x']);
        $this->delete('rank_group2', ['key' => 'x']);

        return true;
    }
}
