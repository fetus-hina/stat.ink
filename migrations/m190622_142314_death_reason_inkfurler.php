<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Query;

final class m190622_142314_death_reason_inkfurler extends Migration
{
    #[Override]
    public function safeUp()
    {
        $type = (new Query())
            ->select('id')
            ->from('death_reason_type2')
            ->where(['key' => 'gadget'])
            ->limit(1)
            ->scalar();

        $this->insert('death_reason2', [
            'key' => 'piropiro',
            'name' => 'Inkfurler',
            'type_id' => $type,
            'weapon_id' => null,
        ]);
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason2', ['key' => 'piropiro']);
    }
}
