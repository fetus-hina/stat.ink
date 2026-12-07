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

final class m170810_080542_french extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->batchInsert('language', ['lang', 'name', 'name_en'], [
            ['fr-FR', 'Français (EU)', 'French (EU)'],
            ['fr-CA', 'Français (NA)', 'French (NA)'],
        ]);

        $frFr = TypeHelper::instanceOf(Language::findOne(['lang' => 'fr-FR']), Language::class)->id;
        $frCa = TypeHelper::instanceOf(Language::findOne(['lang' => 'fr-CA']), Language::class)->id;
        $utf8 = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-8']), Charset::class)->id;
        $utf16 = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-16LE']), Charset::class)->id;
        $ansi = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'CP1252']), Charset::class)->id;

        $this->batchInsert('language_charset', ['language_id', 'charset_id', 'is_win_acp'], [
            [ $frFr, $utf8, false ],
            [ $frFr, $utf16, false ],
            [ $frFr, $ansi, true ],
            [ $frCa, $utf8, false ],
            [ $frCa, $utf16, false ],
            [ $frCa, $ansi, true ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $frFr = TypeHelper::instanceOf(Language::findOne(['lang' => 'fr-FR']), Language::class)->id;
        $frCa = TypeHelper::instanceOf(Language::findOne(['lang' => 'fr-CA']), Language::class)->id;
        $this->delete('language_charset', ['language_id' => [$frFr, $frCa]]);
        $this->delete('language', ['id' => [$frFr, $frCa]]);

        return true;
    }
}
