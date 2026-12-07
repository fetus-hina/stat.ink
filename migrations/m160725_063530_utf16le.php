<?php

/**
 * @copyright Copyright (C) 2015-2016 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\helpers\TypeHelper;
use app\models\Charset;
use app\models\Language;
use yii\db\Migration;

final class m160725_063530_utf16le extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('charset', [
            'name' => 'UTF-16LE',
            'php_name' => 'UTF-16LE',
            'substitute' => ord('?'),
        ]);
        $id = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-16LE']), Charset::class)->id;
        $this->batchInsert('language_charset', ['language_id', 'charset_id', 'is_win_acp'], [
            [ TypeHelper::instanceOf(Language::findOne(['lang' => 'en-US']), Language::class)->id, $id, false ],
            [ TypeHelper::instanceOf(Language::findOne(['lang' => 'en-GB']), Language::class)->id, $id, false ],
            [ TypeHelper::instanceOf(Language::findOne(['lang' => 'es-ES']), Language::class)->id, $id, false ],
            [ TypeHelper::instanceOf(Language::findOne(['lang' => 'es-MX']), Language::class)->id, $id, false ],
            [ TypeHelper::instanceOf(Language::findOne(['lang' => 'ja-JP']), Language::class)->id, $id, false ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $id = TypeHelper::instanceOf(Charset::findOne(['php_name' => 'UTF-16LE']), Charset::class)->id;
        $this->delete('language_charset', ['charset_id' => $id]);
        $this->delete('charset', ['id' => $id]);

        return true;
    }
}
