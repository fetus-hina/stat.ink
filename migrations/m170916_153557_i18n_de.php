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

final class m170916_153557_i18n_de extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('language', ['lang', 'name', 'name_en'], [
            ['de-DE', 'Deutsch', 'German'],
        ]);

        $deDe = TypeHelper::instanceOf(Language::findOne(['lang' => 'de-DE']), Language::class)->id;
        $utf8 = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-8']), Charset::class)->id;
        $utf16 = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-16LE']), Charset::class)->id;
        $ansi = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'CP1252']), Charset::class)->id;

        $this->batchInsert('language_charset', ['language_id', 'charset_id', 'is_win_acp'], [
            [ $deDe, $utf8, false ],
            [ $deDe, $utf16, false ],
            [ $deDe, $ansi, true ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $deDe = TypeHelper::instanceOf(Language::findOne(['lang' => 'de-DE']), Language::class)->id;
        $this->delete('language_charset', ['language_id' => $deDe]);
        $this->delete('language', ['id' => $deDe]);

        return true;
    }
}
