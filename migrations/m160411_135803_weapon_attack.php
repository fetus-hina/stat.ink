<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\SplatoonVersion;
use yii\db\Migration;

final class m160411_135803_weapon_attack extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $this->createTable('weapon_attack', [
            'id' => $this->primaryKey(),
            'main_weapon_id' => $this->integer()->notNull(),
            'version_id' => $this->integer()->notNull()->defaultValue(
                TypeHelper::instanceOf(SplatoonVersion::findOne(['tag' => '1.0.0']), SplatoonVersion::class)->id,
            ),
            'damage' => $this->decimal(4, 1)->notNull(), // 999.9
        ]);
        $this->createIndex('ix_weapon_attack_1', 'weapon_attack', ['main_weapon_id', 'version_id'], true);
        $this->addForeignKey('fk_weapon_attack_1', 'weapon_attack', 'main_weapon_id', 'weapon', 'id');
        $this->addForeignKey('fk_weapon_attack_2', 'weapon_attack', 'version_id', 'splatoon_version', 'id');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->dropTable('weapon_attack');

        return true;
    }
}
