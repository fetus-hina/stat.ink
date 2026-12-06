<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

/**
 * Fix the sequences left behind by m240823_151231_bigrun_map3,
 * which copied the rows from map3 and map3_alias with their ids.
 */
final class m261206_063922_fix_bigrun_map3_sequences extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        foreach ($this->getTables() as $table) {
            $this->db->createCommand()->resetSequence($table)->execute();
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        // There is no need to break the sequences again.
        return true;
    }

    /**
     * @return string[]
     */
    private function getTables(): array
    {
        return [
            '{{%bigrun_map3}}',
            '{{%bigrun_map3_alias}}',
        ];
    }
}
