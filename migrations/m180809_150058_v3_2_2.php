<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\VersionMigration;

final class m180809_150058_v3_2_2 extends Migration
{
    use VersionMigration;

    #[Override]
    public function safeUp()
    {
        $this->upVersion2(
            '3.2',
            '3.2.x',
            '3.2.2',
            '3.2.2',
            new DateTimeImmutable('2018-08-09T11:00:00+09:00'),
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downVersion2('3.2.2', '3.2.1');

        return true;
    }
}
