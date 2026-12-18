<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m180425_200012_rank_x extends Migration
{
    #[Override]
    public function up()
    {
        $this->addColumn(
            'battle2',
            'estimate_x_power',
            $this->integer()->null(),
        );
        $this->addColumn(
            'battle_player2',
            'top_500',
            $this->boolean()->null(),
        );

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropColumn('battle2', 'estimate_x_power');
        $this->dropColumn('battle_player2', 'top_500');

        return true;
    }
}
