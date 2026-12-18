<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m191216_105410_add_disconnect_to_battle2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->addColumn(
            'battle2',
            'has_disconnect',
            $this->boolean()->notNull()->defaultValue(false),
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->dropColumn('battle2', 'has_disconnect');

        return true;
    }
}
