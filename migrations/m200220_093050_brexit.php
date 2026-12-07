<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m200220_093050_brexit extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('country', [
            'key' => 'gb', // It's not UK, for historical reasons outside this project.
            'name' => 'United Kingdom',
        ]);

        $this->insert('timezone_country', [
            'timezone_id' => $this->getUKTimeZone(),
            'country_id' => $this->getUKId(),
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $uk = $this->getUKId();
        $this->delete('timezone_country', [
            'timezone_id' => $this->getUKTimeZone(),
            'country_id' => $uk,
        ]);
        $this->delete('country', ['id' => $uk]);

        return true;
    }

    private function getUKTimeZone(): int
    {
        return $this->key2id('timezone', 'Europe/London', 'identifier');
    }

    private function getUKId(): int
    {
        return $this->key2id('country', 'gb', 'key');
    }
}
