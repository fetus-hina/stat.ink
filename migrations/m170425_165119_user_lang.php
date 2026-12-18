<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m170425_165119_user_lang extends Migration
{
    #[Override]
    public function up()
    {
        $langId = $this->key2id('language', 'ja-JP', 'lang');

        $this->execute(
            'ALTER TABLE {{user}} ' .
            sprintf('ADD COLUMN [[default_language_id]] INTEGER NOT NULL DEFAULT %d ', (int)$langId) .
            'REFERENCES {{language}}([[id]])',
        );

        return true;
    }

    #[Override]
    public function down()
    {
        $this->execute('ALTER TABLE {{user}} ' . implode(', ', [
            'DROP COLUMN [[default_language_id]]',
        ]));

        return true;
    }
}
