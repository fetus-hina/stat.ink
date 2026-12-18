<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m170321_195247_user_switch_friend extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{user}} ' . implode(', ', [
            'ADD COLUMN [[sw_friend_code]] CHAR(12) NULL',
        ]));

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{user}} ' . implode(', ', [
            'DROP COLUMN [[sw_friend_code]]',
        ]));

        return true;
    }
}
