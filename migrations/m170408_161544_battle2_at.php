<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170408_161544_battle2_at extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle2}} RENAME COLUMN [[at]] TO [[created_at]]');
        $this->execute('ALTER TABLE {{battle2}} ADD COLUMN [[updated_at]] TIMESTAMP(0) WITH TIME ZONE NOT NULL');

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle2}} DROP COLUMN [[updated_at]]');
        $this->execute('ALTER TABLE {{battle2}} RENAME COLUMN [[created_at]] TO [[at]]');

        return true;
    }
}
