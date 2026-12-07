<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170328_131728_weapon_category2 extends Migration
{
    #[Override]
    public function up()
    {
        $this->createTable('weapon_category2', [
            'id' => $this->primaryKey(),
            'key' => $this->apiKey(),
            'name' => $this->string(32)->notNull()->unique(),
        ]);
        $this->batchInsert('weapon_category2', ['key', 'name'], [
            [ 'shooter', 'Shooters' ],
            [ 'roller', 'Rollers' ],
            [ 'charger', 'Chargers' ],
            [ 'slosher', 'Sloshers' ],
            [ 'splatling', 'Splatlings' ],
        ]);

        return true;
    }

    #[Override]
    public function down()
    {
        $this->dropTable('weapon_category2');

        return true;
    }
}
