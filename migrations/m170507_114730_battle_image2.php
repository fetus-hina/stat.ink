<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170507_114730_battle_image2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('battle_image2', [
            'id' => $this->bigPrimaryKey(),
            'battle_id' => $this->bigPkRef('battle2'),
            'type_id' => $this->pkRef('battle_image_type'),
            'filename' => $this->string(64)->notNull()->unique(),
            'UNIQUE ([[battle_id]], [[type_id]])',
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('battle_image2');

        return true;
    }
}
