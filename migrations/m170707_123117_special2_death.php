<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170707_123117_special2_death extends Migration
{
    #[Override]
    public function safeUp()
    {
        $typeId = $this->key2id('death_reason_type2', 'special');
        $specialId = $this->key2id('special2', 'sphere');
        $this->insert('death_reason2', [
            'key' => 'sphere',
            'name' => 'Baller',
            'type_id' => $typeId,
            'special_id' => $specialId,
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason2', ['key' => 'sphere']);

        return true;
    }
}
