<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170924_143044_type_reelgun extends Migration
{
    #[Override]
    public function up()
    {
        $list = [
            'shooter' => 1,
            'blaster' => 2,
            'reelgun' => 3,
            'maneuver' => 4,
            'roller' => 1,
            'brush' => 2,
            'charger' => 1,
            'splatling' => 1,
            'slosher' => 1,
            'brella' => 1,
        ];
        $this->execute('ALTER TABLE {{weapon_type2}} ADD COLUMN [[rank]] INTEGER');
        $transaction = $this->db->beginTransaction();
        $this->insert('weapon_type2', [
            'key' => 'reelgun',
            'name' => 'Nozzlenose',
            'category_id' => $this->key2id('weapon_category2', 'shooter'),
        ]);
        foreach ($list as $key => $rank) {
            $this->update('weapon_type2', ['rank' => $rank], ['key' => $key]);
        }
        $this->update(
            'weapon2',
            ['type_id' =>
                $this->key2id('weapon_type2', 'reelgun'),
            ],
            ['key' => ['l3reelgun', 'h3reelgun']],
        );
        $transaction->commit();
        $this->execute('ALTER TABLE {{weapon_type2}} ALTER COLUMN [[rank]] SET NOT NULL');
        $this->createIndex('ix_weapon_type2_1', 'weapon_type2', ['category_id', 'rank'], true);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->update(
            'weapon2',
            ['type_id' =>
                $this->key2id('weapon_type2', 'shooter'),
            ],
            ['type_id' =>
                $this->key2id('weapon_type2', 'reelgun'),
            ],
        );
        $this->dropIndex('ix_weapon_type2_1', 'weapon_type2');
        $this->delete('weapon_type2', ['key' => 'reelgun']);
        $this->execute('ALTER TABLE {{weapon_type2}} DROP COLUMN [[rank]]');

        return true;
    }
}
