<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m200501_084522_north_korea extends Migration
{
    #[Override]
    public function safeUp()
    {
        $krID = $this->key2id('country', 'kr');
        $this->update('country', ['name' => 'South Korea (ROK)'], ['id' => $krID]);
        $this->update('timezone', ['name' => 'South Korea (ROK)'], ['identifier' => 'Asia/Seoul']);

        $this->insert('country', ['key' => 'kp', 'name' => 'North Korea (DPRK)']);
        $kpID = (int)$this->db->getLastInsertID();

        $region = $this->key2id('region', 'jp');
        $tzGroup = $this->key2id('timezone_group', 'East Asia', 'name');
        $this->insert('timezone', [
            'identifier' => 'Asia/Pyongyang',
            'name' => 'North Korea (DPRK)',
            'order' => 0x7fffffff,
            'region_id' => $region,
            'group_id' => $tzGroup,
        ]);
        $pyongyang = (int)$this->db->getLastInsertID();
        $this->insert('timezone_country', ['timezone_id' => $pyongyang, 'country_id' => $kpID]);

        $list = [
            'Asia/Tokyo' => 1,
            'Asia/Seoul' => 2,
            'Asia/Pyongyang' => 3,
            'Asia/Shanghai' => 4,
            'Asia/Urumqi' => 5,
            'Asia/Taipei' => 6,
            'Asia/Ulaanbaatar' => 7,
            'Asia/Hovd' => 8,
        ];
        foreach ($list as $tz => $order) {
            $this->update('timezone', ['order' => 0x70000000 + $order], ['identifier' => $tz]);
        }
        foreach ($list as $tz => $order) {
            $this->update('timezone', ['order' => $order], ['identifier' => $tz]);
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $krID = $this->key2id('country', 'kr');
        $kpID = $this->key2id('country', 'kp');

        $this->delete('timezone_country', ['country_id' => $kpID]);
        $this->delete('timezone', ['identifier' => 'Asia/Pyongyang']);
        $this->delete('country', ['id' => $kpID]);

        $this->update('timezone', ['name' => 'Korea'], ['identifier' => 'Asia/Seoul']);
        $this->update('country', ['name' => 'Korea'], ['id' => $krID]);

        return true;
    }
}
