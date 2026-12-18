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

final class m160724_123800_lang_charset_data extends Migration
{
    #[Override]
    public function safeUp()
    {
        $langs = $this->getLanguages();
        $charsets = $this->getCharsets();
        $this->batchInsert('language_charset', ['language_id', 'charset_id', 'is_win_acp'], [
            [ $langs['en-US'], $charsets['UTF-8'], false ],

            [ $langs['en-GB'], $charsets['UTF-8'], false ],

            [ $langs['ja-JP'], $charsets['UTF-8'], false ],
            [ $langs['ja-JP'], $charsets['CP932'], true ],

            [ $langs['es-ES'], $charsets['UTF-8'], false ],
            [ $langs['es-ES'], $charsets['CP1252'], true ],

            [ $langs['es-MX'], $charsets['UTF-8'], false ],
            [ $langs['es-MX'], $charsets['CP1252'], true ],
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $this->delete('language_charset');

        return true;
    }

    /**
     * @return array<string, int>
     */
    private function getLanguages(): array
    {
        $ret = [];
        foreach (Language::find()->asArray()->all() as $row) {
            $ret[TypeHelper::string($row['lang'])] = TypeHelper::int($row['id']);
        }
        return $ret;
    }

    /**
     * @return array<string, int>
     */
    private function getCharsets(): array
    {
        $ret = [];
        foreach (Charset::find()->asArray()->all() as $row) {
            $ret[TypeHelper::string($row['php_name'])] = TypeHelper::int($row['id']);
        }
        return $ret;
    }
}
