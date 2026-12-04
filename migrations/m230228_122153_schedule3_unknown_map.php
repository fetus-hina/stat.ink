<?php

/**
 * @copyright Copyright (C) 2015-2023 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m230228_122153_schedule3_unknown_map extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->alterColumn(
            '{{%schedule_map3}}',
            'map_id',
            (string)$this->integer()->null(),
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->alterColumn(
            '{{%schedule_map3}}',
            'map_id',
            (string)$this->integer()->notNull(),
        );

        return true;
    }
}
