<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\VersionMigration;

final class m181214_093803_s2_v4_3_1 extends Migration
{
    use VersionMigration;

    #[Override]
    public function safeUp()
    {
        $this->upVersion2(
            '4.3',
            '4.3.x',
            '4.3.1',
            '4.3.1',
            new DateTimeImmutable('2018-12-19T11:00:00+09:00'),
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downVersion2('4.3.1', '4.3.0');

        return true;
    }
}
