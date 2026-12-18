<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160817_073650_nawabari_bonus extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('turfwar_win_bonus', [
            'id' => $this->primaryKey(),
            'bonus' => $this->integer()->notNull(),
            'start_at' => 'TIMESTAMP(0) WITH TIME ZONE NOT NULL',
        ]);
        $this->batchInsert('turfwar_win_bonus', ['bonus', 'start_at'], [
            [ 300, '2015-05-28 00:00:00+09' ],
            [ 1000, '2016-07-24 19:03:00+09' ],
        ]);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('turfwar_win_bonus');

        return true;
    }
}
