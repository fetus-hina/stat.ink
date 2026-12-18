<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171015_194127_add_timezone extends Migration
{
    #[Override]
    public function safeUp()
    {
        $regionNA = $this->key2id('region', 'na');

        $groupOceania = $this->key2id('timezone_group', 'Australia/Oceania', 'name');

        $countryUS = $this->key2id('country', 'us');

        $this->insert('timezone', [
            'identifier' => 'Pacific/Guam',
            'name' => 'Guam Time',
            'order' => 32,
            'region_id' => $regionNA,
            'group_id' => $groupOceania,
        ]);
        $tz = $this->key2id('timezone', 'Pacific/Guam', 'identifier');
        $this->insert('timezone_country', [
            'timezone_id' => $tz,
            'country_id' => $countryUS,
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $tz = $this->key2id('timezone', 'Pacific/Guam', 'identifier');

        $this->delete('timezone_country', ['timezone_id' => $tz]);
        $this->delete('timezone', ['id' => $tz]);

        return true;
    }
}
