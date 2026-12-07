<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m181102_110631_update_salmon_fail_reason extends Migration
{
    #[Override]
    public function safeUp()
    {
        foreach ($this->getMap() as $old => $new) {
            $this->update(
                'salmon_fail_reason2',
                ['key' => $new],
                ['key' => $old],
            );
        }

        return true;
    }

    #[Override]
    public function safeDown()
    {
        foreach ($this->getMap() as $old => $new) {
            $this->update(
                'salmon_fail_reason2',
                ['key' => $old],
                ['key' => $new],
            );
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    public function getMap(): array
    {
        return [
            // old => new
            'annihilated' => 'wipe_out',
            'time_up' => 'time_limit',
        ];
    }
}
