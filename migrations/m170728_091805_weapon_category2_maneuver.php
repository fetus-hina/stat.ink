<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170728_091805_weapon_category2_maneuver extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('weapon_type2', [
            'key' => 'maneuver',
            'name' => 'Dualies',
            'category_id' => $this->key2id('weapon_category2', 'shooter'),
        ]);
        $this->update(
            'weapon2',
            [
                'type_id' => $this->key2id('weapon_type2', 'maneuver'),
            ],
            [
                'key' => [
                    'manueuver', 'manueuver_collabo', 'sputtery',
                ],
            ],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'weapon2',
            [
                'type_id' => $this->key2id('weapon_type2', 'shooter'),
            ],
            [
                'type_id' => $this->key2id('weapon_type2', 'maneuver'),
            ],
        );
        $this->delete('weapon_type2', ['key' => 'maneuver']);

        return true;
    }
}
