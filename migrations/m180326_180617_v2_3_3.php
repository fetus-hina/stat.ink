<?php

/**
 * @copyright Copyright (C) 2015-2018 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\db\VersionMigration;

final class m180326_180617_v2_3_3 extends Migration
{
    use VersionMigration;

    #[Override]
    public function safeUp()
    {
        $this->upVersion2(
            '2.3',
            '2.3.x',
            '2.3.3',
            '2.3.3',
            new DateTimeImmutable('2018-03-26T11:00:00+09:00'),
        );

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->downVersion2('2.3.3', '2.3.2');

        return true;
    }
}
