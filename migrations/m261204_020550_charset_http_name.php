<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;

final class m261204_020550_charset_http_name extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->addColumn('{{%charset}}', 'http_name', (string)$this->string(32)->null());

        // The names of the WHATWG Encoding Standard, which the browsers read in the charset of a Content-Type
        foreach ($this->getHttpNames() as $phpName => $httpName) {
            $this->update('{{%charset}}', ['http_name' => $httpName], ['php_name' => $phpName]);
        }

        $this->alterColumn('{{%charset}}', 'http_name', 'SET NOT NULL');

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $this->dropColumn('{{%charset}}', 'http_name');

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    protected function vacuumTables(): array
    {
        return [
            '{{%charset}}',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getHttpNames(): array
    {
        return [
            'CP1251' => 'windows-1251',
            'CP1252' => 'windows-1252',
            'CP932' => 'Shift_JIS',
            'CP936' => 'GBK',
            'CP949' => 'EUC-KR',
            'CP950' => 'Big5',
            'EUC-KR' => 'EUC-KR',
            'GB18030' => 'gb18030',
            'UTF-16LE' => 'UTF-16LE',
            'UTF-8' => 'UTF-8',
        ];
    }
}
