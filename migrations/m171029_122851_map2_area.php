<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\StageMigration;

final class m171029_122851_map2_area extends Migration
{
    use StageMigration;

    #[Override]
    public function safeUp()
    {
        $this->setArea($this->getList());

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update(
            'map2',
            ['area' => null],
            ['key' => array_keys($this->getList())],
        );

        return true;
    }

    /**
     * @return array<string, int>
     */
    public function getList(): array
    {
        return [
            'mozuku' => 2315,
            'engawa' => 2250,
            'bbass' => 1947,
        ];
    }
}
