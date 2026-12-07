<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160107_100431_fiend extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update(
            'fest_title',
            ['key' => 'fiend'],
            ['key' => 'friend'],
        );
        $this->update(
            'fest_title_gender',
            ['name' => '{0} Fiend'],
            ['name' => '{0} Friend'],
        );
        $this->update(
            'fest_title_gender',
            ['name' => '{1} Fiend'],
            ['name' => '{1} Friend'],
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'fest_title',
            ['key' => 'friend'],
            ['key' => 'fiend'],
        );
        $this->update(
            'fest_title_gender',
            ['name' => '{0} Friend'],
            ['name' => '{0} Fiend'],
        );
        $this->update(
            'fest_title_gender',
            ['name' => '{1} Friend'],
            ['name' => '{1} Fiend'],
        );

        return true;
    }
}
