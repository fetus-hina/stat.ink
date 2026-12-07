<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160825_124015_rank2int extends Migration
{
    /**
     * @return bool
     */
    #[Override]
    public function up()
    {
        $list = ['c-', 'c', 'c+', 'b-', 'b', 'b+', 'a-', 'a', 'a+', 's', 's+'];
        $this->execute('ALTER TABLE {{rank}} ADD COLUMN [[int_base]] INTEGER');
        foreach ($list as $i => $key) {
            $this->update('rank', ['int_base' => $i * 100], ['key' => $key]);
        }
        $this->execute('ALTER TABLE {{rank}} ALTER COLUMN [[int_base]] SET NOT NULL');

        return true;
    }

    /**
     * @return bool
     */
    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{rank}} DROP COLUMN [[int_base]]');

        return true;
    }
}
