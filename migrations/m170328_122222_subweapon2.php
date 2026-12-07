<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170328_122222_subweapon2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('subweapon2', [
            'id' => $this->primaryKey(),
            'key' => $this->apiKey(),
            'name' => $this->string(32)->notNull()->unique(),
        ]);
        $this->batchInsert('subweapon2', ['key', 'name'], [
            [ 'curlingbomb', 'Curling Bomb' ],
            [ 'kyubanbomb', 'Suction Bomb' ],
            [ 'quickbomb', 'Burst Bomb' ],
            [ 'splashbomb', 'Splat Bomb' ],
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('subweapon2');

        return true;
    }
}
