<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m150923_123420_weapon_type extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('weapon_type', [
            'id' => $this->primaryKey(),
            'key' => $this->string(16)->notNull()->unique(),
            'name' => $this->string(16)->notNull()->unique(),
        ]);
        $this->batchInsert('weapon_type', ['key', 'name'], [
            [ 'shooter', 'Shooters' ],
            [ 'roller', 'Rollers' ],
            [ 'charger', 'Chargers' ],
            [ 'slosher', 'Sloshers' ],
            [ 'splatling', 'Splatlings' ],
        ]);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('weapon_type');

        return true;
    }
}
