<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Expression;
use yii\db\Query;

final class m170728_092851_weapon2_dual extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->upWeapon('dualsweeper', 'Dual Squelcher', 'maneuver', 'pointsensor', 'missile');
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('death_reason2', ['key' => 'dualsweeper']);
        $this->delete('weapon2', ['key' => 'dualsweeper']);
    }

    private function upWeapon(
        string $key,
        string $name,
        string $type,
        string $sub,
        string $special,
        ?string $main = null,
        ?string $canonical = null,
    ) {
        $this->insert('weapon2', [
            'key' => $key,
            'name' => $name,
            'type_id' => $this->findId('weapon_type2', $type),
            'subweapon_id' => $this->findId('subweapon2', $sub),
            'special_id' => $this->findId('special2', $special),
            'main_group_id' => $main !== null
                ? $this->findId('weapon2', $main)
                : new Expression("currval('weapon2_id_seq'::regclass)"),
            'canonical_id' => $canonical !== null
                ? $this->findId('weapon2', $canonical)
                : new Expression("currval('weapon2_id_seq'::regclass)"),
        ]);

        $this->insert('death_reason2', [
            'key' => $key,
            'name' => $name,
            'type_id' => $this->findId('death_reason_type2', 'main'),
            'weapon_id' => $this->findId('weapon2', $key),
        ]);
    }

    private function findId(string $table, string $key): int
    {
        return (new Query())
            ->select('id')
            ->from($table)
            ->where(['key' => $key])
            ->limit(1)
            ->scalar();
    }
}
