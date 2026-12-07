<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151227_131628_battle_gears extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->execute('ALTER TABLE {{battle}} ' . implode(', ', [
            'ADD COLUMN [[headgear_id]] BIGINT NULL',
            'ADD COLUMN [[clothing_id]] BIGINT NULL',
            'ADD COLUMN [[shoes_id]] BIGINT NULL',
        ]));
        $this->addForeignKey('fk_battle_13', 'battle', 'headgear_id', 'gear_configuration', 'id');
        $this->addForeignKey('fk_battle_14', 'battle', 'clothing_id', 'gear_configuration', 'id');
        $this->addForeignKey('fk_battle_15', 'battle', 'shoes_id', 'gear_configuration', 'id');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{battle}} ' . implode(', ', [
            'DROP COLUMN [[headgear_id]]',
            'DROP COLUMN [[clothing_id]]',
            'DROP COLUMN [[shoes_id]]',
        ]));

        return true;
    }
}
