<?php

/**
 * @copyright Copyright (C) 2015-2017 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use app\models\Charset;
use app\models\Language;

final class m170922_182635_i18n_it extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('language', ['lang', 'name', 'name_en'], [
            ['it-IT', 'Italiano', 'Italian'],
        ]);

        $itIt = TypeHelper::instanceOf(Language::findOne(['lang' => 'it-IT']), Language::class)->id;
        $utf8 = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-8']), Charset::class)->id;
        $utf16 = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-16LE']), Charset::class)->id;
        $ansi = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'CP1252']), Charset::class)->id;

        $this->batchInsert('language_charset', ['language_id', 'charset_id', 'is_win_acp'], [
            [ $itIt, $utf8, false ],
            [ $itIt, $utf16, false ],
            [ $itIt, $ansi, true ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $itIt = TypeHelper::instanceOf(Language::findOne(['lang' => 'it-IT']), Language::class)->id;
        $this->delete('language_charset', ['language_id' => $itIt]);
        $this->delete('language', ['id' => $itIt]);

        return true;
    }
}
