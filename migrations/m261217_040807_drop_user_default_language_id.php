<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

/**
 * Drops the language of the users, which only OStatus used
 */
final class m261217_040807_drop_user_default_language_id extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->dropColumn('{{%user}}', 'default_language_id');

        return true;
    }

    /**
     * Adds the column again as m170425_165119_user_lang did, with ja-JP for all the users
     *
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->addColumn(
            '{{%user}}',
            'default_language_id',
            $this->pkRef('{{%language}}')
                ->notNull()
                ->defaultValue($this->key2id('{{%language}}', 'ja-JP', 'lang')),
        );

        return true;
    }
}
