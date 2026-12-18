<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170720_202004_weapon2_key extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute(
            'ALTER TABLE {{weapon2}} ' .
            'ALTER COLUMN [[key]] SET DATA TYPE VARCHAR(32)',
        );
        $this->execute(
            'ALTER TABLE {{death_reason2}} ' .
            'ALTER COLUMN [[key]] SET DATA TYPE VARCHAR(32)',
        );

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute(
            'ALTER TABLE {{weapon2}} ' .
            'ALTER COLUMN [[key]] SET DATA TYPE VARCHAR(16)',
        );
        $this->execute(
            'ALTER TABLE {{death_reason2}} ' .
            'ALTER COLUMN [[key]] SET DATA TYPE VARCHAR(16)',
        );

        return true;
    }
}
