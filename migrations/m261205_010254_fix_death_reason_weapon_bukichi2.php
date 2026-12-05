<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m261205_010254_fix_death_reason_weapon_bukichi2 extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        // m160606_083853_weapon_bukichi2_2 and m160607_015542_weapon_bukichi2_3 registered these
        // death reasons with the weapon they are based on
        foreach (array_keys($this->getData()) as $key) {
            $this->update(
                '{{%death_reason}}',
                ['weapon_id' => $this->key2id('{{%weapon}}', $key)],
                ['key' => $key],
            );
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        foreach ($this->getData() as $key => $wrongWeaponKey) {
            $this->update(
                '{{%death_reason}}',
                ['weapon_id' => $this->key2id('{{%weapon}}', $wrongWeaponKey)],
                ['key' => $key],
            );
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%death_reason}}',
        ];
    }

    /**
     * @return array<string, string> The key of the death reason (and of its weapon) => the key of the weapon registered by mistake
     */
    private function getData(): array
    {
        return [
            'barrelspinner_remix' => 'barrelspinner',
            'bold_7' => 'bold',
            'promodeler_pg' => 'promodeler_mg',
        ];
    }
}
