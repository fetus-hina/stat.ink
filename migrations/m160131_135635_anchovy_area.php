<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160131_135635_anchovy_area extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->update('map', [
            'area' => 2293,
        ], [
            'key' => 'anchovy',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->update('map', [
            'area' => null,
        ], [
            'key' => 'anchovy',
        ]);

        return true;
    }
}
