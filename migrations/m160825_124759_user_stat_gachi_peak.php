<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160825_124759_user_stat_gachi_peak extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{user_stat}} ADD COLUMN [[gachi_rank_peak]] INTEGER NOT NULL DEFAULT 0');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{user_stat}} DROP COLUMN [[gachi_rank_peak]]');

        return true;
    }
}
