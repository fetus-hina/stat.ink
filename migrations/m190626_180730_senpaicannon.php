<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m190626_180730_senpaicannon extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'death_reason2',
            ['name' => 'Princess Cannon'],
            ['key' => 'senpaicannon'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'death_reason2',
            ['name' => 'Senpai Cannon'],
            ['key' => 'senpaicannon'],
        );

        return true;
    }
}
