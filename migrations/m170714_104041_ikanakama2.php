<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170714_104041_ikanakama2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->addColumn('user', 'ikanakama2', $this->integer());

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropColumn('user', 'ikanakama2');

        return true;
    }
}
