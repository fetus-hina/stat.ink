<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151001_100307_fix_timezone extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'timezone',
            ['name' => 'Hawaii Time'],
            ['identifier' => 'Pacific/Honolulu'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'timezone',
            ['name' => 'Hawaii'],
            ['identifier' => 'Pacific/Honolulu'],
        );

        return true;
    }
}
