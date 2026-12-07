<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m171103_185043_gear2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        foreach ($this->getData() as $d) {
            $this->update('gear2', ['key' => $d[1]], ['key' => $d[0]]);
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        foreach ($this->getData() as $d) {
            $this->update('gear2', ['key' => $d[0]], ['key' => $d[1]]);
        }

        return true;
    }

    /**
     * @return list<array{string, string}>
     */
    public function getData(): array
    {
        return [
            ['baby_jelly_shirt_tie', 'baby_jelly_shirt_and_tie'],
            ['shirt_tie', 'shirt_and_tie'],
            ['blue_black_squidkid_iv', 'blue_and_black_squidkid_iv'],
            ['red_black_squidkid_iv', 'red_and_black_squidkid_iv'],
        ];
    }
}
