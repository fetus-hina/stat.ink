<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m181109_112822_salmon_fail_badge extends Migration
{
    #[Override]
    public function up()
    {
        $this->addColumns('salmon_fail_reason2', [
            'short_name' => $this->string(32)->null(),
            'color' => $this->string(32)->null(),
        ]);
        return $this->db->transaction(fn (): bool => $this->safeUp());
    }

    #[Override]
    public function safeUp(): bool
    {
        $this->update(
            'salmon_fail_reason2',
            ['name' => 'Time is up', 'short_name' => 'Time', 'color' => 'warning'],
            ['key' => 'time_limit'],
        );
        $this->update(
            'salmon_fail_reason2',
            ['name' => 'Wipe out', 'short_name' => 'Wiped', 'color' => 'info'],
            ['key' => 'wipe_out'],
        );
        return true;
    }

    #[Override]
    public function down()
    {
        $status = $this->db->transaction(fn (): bool => $this->safeDown());
        if (!$status) {
            return $status;
        }
        $this->dropColumns('salmon_fail_reason2', [
            'short_name',
            'color',
        ]);

        return true;
    }

    #[Override]
    public function safeDown(): bool
    {
        $this->update(
            'salmon_fail_reason2',
            ['name' => 'Time was up'],
            ['key' => 'time_limit'],
        );
        $this->update(
            'salmon_fail_reason2',
            ['name' => 'Dead all players'],
            ['key' => 'wipe_out'],
        );
        return true;
    }
}
