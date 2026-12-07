<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151126_103013_index extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createIndex('ix_battle_1', 'battle', 'user_id');
        $this->createIndex('ix_battle_2', 'battle', 'at');
        $this->createIndex('ix_battle_image_1', 'battle_image', 'battle_id');
        $this->createIndex('ix_battle_player_1', 'battle_player', 'battle_id');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropIndex('ix_battle_1', 'battle');
        $this->dropIndex('ix_battle_2', 'battle');
        $this->dropIndex('ix_battle_image_1', 'battle_image');
        $this->dropIndex('ix_battle_player_1', 'battle_player');

        return true;
    }
}
