<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170707_115730_map2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('map2', ['key', 'name', 'short_name', 'area', 'release_at'], [
            [
                'chozame',
                'Sturgeon Shipyard',
                'Shipyard',
                null,
                null,
            ],
            [
                'hokke',
                'Port Mackerel',
                'Port',
                null,
                null,
            ],
            [
                'tachiuo',
                'Moray Towers',
                'Towers',
                null,
                null,
            ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('map2', [
            'key' => [
                'chozame',
                'hokke',
                'tachiuo',
            ],
        ]);

        return true;
    }
}
