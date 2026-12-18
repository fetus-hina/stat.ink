<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170828_102311_blackout2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute(
            'ALTER TABLE {{user}} ' .
            "ADD COLUMN [[blackout_list]] blackout_type DEFAULT 'not-friend'::blackout_type ",
        );

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute(
            'ALTER TABLE {{user}} DROP COLUMN [[blackout_list]]',
        );

        return true;
    }
}
