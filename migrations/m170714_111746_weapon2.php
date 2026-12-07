<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use yii\db\Expression;

final class m170714_111746_weapon2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->upSpecial();
        $this->upSushikora();

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downSpecial();
        $this->downSushikora();

        return true;
    }

    private function upSpecial(): void
    {
        // 名前間違ってた
        $this->update(
            'special2',
            ['name' => 'Bomb Launcher'],
            ['key' => 'pitcher'],
        );

        // バブルランチャー
        $this->insert('special2', [
            'key' => 'bubble',
            'name' => 'Bubble Blower',
        ]);
        $this->insert('death_reason2', [
            'key' => 'bubble',
            'name' => 'Bubble Blower',
            'type_id' => $this->key2id('death_reason_type2', 'special'),
            'special_id' => $this->key2id('special2', 'bubble'),
        ]);
    }

    private function downSpecial(): void
    {
        $bubble = $this->key2id('special2', 'bubble');
        $this->delete('death_reason2', ['special_id' => $bubble]);
        $this->delete('special2', ['id' => $bubble]);

        // 一応壊れていた名前も戻す
        $this->update(
            'special2',
            ['name' => 'Bubble Blower'],
            ['key' => 'pitcher'],
        );
    }

    private function upSushikora(): void
    {
        $shooter = $this->key2id('weapon_type2', 'shooter');

        $bomb = $this->key2id('subweapon2', 'splashbomb');

        $jetpack = $this->key2id('special2', 'jetpack');

        $sshooter = $this->key2id('weapon2', 'sshooter');

        $this->insert('weapon2', [
            'key' => 'sshooter_collabo',
            'name' => 'Tentatek Splattershot',
            'type_id' => $shooter,
            'subweapon_id' => $bomb,
            'special_id' => $jetpack,
            'canonical_id' => new Expression("currval('weapon2_id_seq'::regclass)"),
            'main_group_id' => $sshooter,
        ]);

        $weapon = $this->key2id('weapon2', 'sshooter_collabo');

        $this->insert('death_reason2', [
            'key' => 'sshooter_collabo',
            'name' => 'Tentatek Splattershot',
            'type_id' => $this->key2id('death_reason_type2', 'main'),
            'weapon_id' => $weapon,
        ]);
    }

    private function downSushikora(): void
    {
        $weapon = $this->key2id('weapon2', 'sshooter_collabo');
        $this->delete('death_reason2', ['weapon_id' => $weapon]);
        $this->delete('weapon2', ['id' => $weapon]);
    }
}
