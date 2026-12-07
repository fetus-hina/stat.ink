<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151120_183237_events extends Migration
{
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle}} ADD COLUMN {{events}} JSONB');

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle}} DROP COLUMN {{events}}');

        return true;
    }
}
