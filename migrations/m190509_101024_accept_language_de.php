<?php

/**
 * @copyright Copyright (C) 2015-2019 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m190509_101024_accept_language_de extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('accept_language', [
            'rule' => 'de*',
            'language_id' => $this->key2id('language', 'de-DE', 'lang'),
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('accept_language', [
            'rule' => 'de*',
        ]);

        return true;
    }
}
