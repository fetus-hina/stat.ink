<?php

/**
 * @copyright Copyright (C) 2015-2024 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m240229_140806_fix_octoshooter_replica_release_date extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->update(
            '{{%weapon3}}',
            ['release_at' => '2024-02-22T02:00:00+00:00'],
            ['key' => 'octoshooter_replica'],
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->update(
            '{{%weapon3}}',
            ['release_at' => '2022-02-22T02:00:00+00:00'],
            ['key' => 'octoshooter_replica'],
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%weapon3}}',
        ];
    }
}
