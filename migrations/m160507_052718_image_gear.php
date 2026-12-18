<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use yii\db\Migration;

final class m160507_052718_image_gear extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('battle_image_type', [
            'id' => 3,
            'name' => 'ギア',
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('battle_image_type', ['id' => 3]);

        return true;
    }
}
