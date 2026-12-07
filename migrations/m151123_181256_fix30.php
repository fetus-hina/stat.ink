<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151123_181256_fix30 extends Migration
{
    #[Override]
    public function safeUp()
    {
        // https://github.com/fetus-hina/stat.ink/issues/30
        // "Bamboozler 14 Mk II" が "mboozler 14 Mk II" になってしまっている問題
        $this->update(
            'death_reason',
            ['name' => 'Bamboozler 14 Mk II'],
            ['key' => 'bamboo14mk2'],
        );

        return true;
    }

    /**
     * このコードは絶対に必要ない
     */
    #[Override]
    public function safeDown()
    {
        $this->update(
            'death_reason',
            ['name' => 'mboozler 14 Mk II'],
            ['key' => 'bamboo14mk2'],
        );

        return true;
    }
}
