<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m190618_234849_add_index_to_gearconf2 extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->createIndex(
            'gear_configuration_secondary2_config_id',
            'gear_configuration_secondary2',
            ['config_id', 'id'],
            true, // id を含めているので unique になる
        );

        return true;
    }

    #[Override]
    protected function afterUp(): void
    {
        $this->execute('VACUUM ANALYZE gear_configuration_secondary2');
    }

    #[Override]
    public function safeDown()
    {
        $this->dropIndex(
            'gear_configuration_secondary2_config_id',
            'gear_configuration_secondary2',
        );

        return true;
    }
}
