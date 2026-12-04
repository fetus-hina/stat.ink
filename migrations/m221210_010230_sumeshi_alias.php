<?php

/**
 * @copyright Copyright (C) 2015-2022 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m221210_010230_sumeshi_alias extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->insert('{{%map3_alias}}', [
            'key' => '100',
            'map_id' => $this->key2id('{{%map3}}', 'sumeshi'),
        ]);

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->delete('{{%map3_alias}}', ['key' => '100']);

        return true;
    }
}
