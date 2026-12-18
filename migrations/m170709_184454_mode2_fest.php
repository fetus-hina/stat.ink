<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170709_184454_mode2_fest extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('mode2', [
            'key' => 'fest',
            'name' => 'Splatfest',
        ]);
        $this->insert('mode_rule2', [
            'mode_id' => $this->key2id('mode2', 'fest'),
            'rule_id' => $this->key2id('rule2', 'nawabari'),
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $modeId = $this->key2id('mode2', 'fest');
        $this->delete('mode_rule2', ['mode_id' => $modeId]);
        $this->delete('mode2', ['id' => $modeId]);

        return true;
    }
}
