<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m200827_205403_chinese extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('support_level', [
            'id' => 5,
            'name' => 'Machine',
        ]);

        $this->insert('language', [
            'lang' => 'zh-CN',
            'name' => '简体中文',
            'name_en' => 'Chinese (Simplified)',
            'support_level_id' => 5,
        ]);

        $this->batchInsert(
            'charset',
            ['name', 'php_name', 'substitute', 'is_unicode', 'order'],
            [
                ['GBK(GB 2312)', 'CP936', 63, false, 14],
                ['GB 18030', 'GB18030', 63, false, 15],
            ],
        );

        $chinese = $this->getChineseLanguageId();
        $this->batchInsert(
            'language_charset',
            ['language_id', 'charset_id', 'is_win_acp'],
            array_map(
                static fn (array $_): array => [$chinese, $_[0], $_[1]],
                $this->getCharsetIds(),
            ),
        );

        $this->insert('accept_language', [
            'rule' => 'zh*',
            'language_id' => $chinese,
        ]);

        return true;
    }

    #[Override]
    public function safeDown()
    {
        $chinese = $this->getChineseLanguageId();
        $this->delete('accept_language', ['language_id' => $chinese]);
        $this->delete('language_charset', ['language_id' => $chinese]);
        $this->delete('language', ['id' => $chinese]);
        $this->delete(
            'charset',
            [
                'id' => array_map(
                    static fn (array $_): int => $_[0],
                    $this->getChineseCharsetIds(),
                ),
            ],
        );
        $this->delete('support_level', ['id' => 5]);

        return true;
    }

    public function getChineseLanguageId(): int
    {
        return $this->key2id('language', 'zh-CN', 'lang');
    }

    /**
     * @return array<array{int, bool}>
     */
    public function getCharsetIds(): array
    {
        return array_merge(
            $this->getChineseCharsetIds(),
            $this->getUnicodeCharsetIds(),
        );
    }

    /**
     * @return array<array{int, bool}>
     */
    public function getChineseCharsetIds(): array
    {
        return array_map(
            static fn (array $row): array => [TypeHelper::int($row['id']), $row['php_name'] === 'CP936'],
            (new Query())
                ->select('*')
                ->from('charset')
                ->where(['php_name' => ['CP936', 'GB18030']])
                ->orderBy(['id' => SORT_ASC])
                ->all(),
        );
    }

    /**
     * @return array<array{int, bool}>
     */
    public function getUnicodeCharsetIds(): array
    {
        return array_map(
            static fn (mixed $value): array => [TypeHelper::int($value), false],
            (new Query())
                ->select('id')
                ->from('charset')
                ->where(['php_name' => ['UTF-8', 'UTF-16LE']])
                ->orderBy(['id' => SORT_ASC])
                ->column(),
        );
    }
}
