<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170813_090339_name extends Migration
{
    #[Override]
    public function up()
    {
        $this->addColumn('battle_player2', 'name', 'VARCHAR(10) NULL');

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropColumn('battle_player2', 'name');

        return true;
    }
}
