<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m151006_113327_profile extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $sql = sprintf(
            'ALTER TABLE {{user}} %s',
            implode(', ', [
                'ADD COLUMN [[nnid]] VARCHAR(16)',
                'ADD COLUMN [[twitter]] VARCHAR(15)',
                'ADD COLUMN [[ikanakama]] INTEGER',
            ]),
        );
        $this->execute($sql);

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $sql = sprintf(
            'ALTER TABLE {{user}} %s',
            implode(', ', [
                'DROP COLUMN [[nnid]]',
                'DROP COLUMN [[twitter]]',
                'DROP COLUMN [[ikanakama]]',
            ]),
        );
        $this->execute($sql);

        return true;
    }
}
