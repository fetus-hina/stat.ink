<?php

/**
 * @copyright Copyright (C) 2015-2020 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m200829_210631_traditional_chinese extends Migration
{
    #[Override]
    public function safeUp()
    {
        $this->insert('language', [
            'lang' => 'zh-TW',
            'name' => '繁體中文',
            'name_en' => 'Chinese (Traditional)',
            'support_level_id' => 5,
        ]);

        $this->batchInsert(
            'charset',
            ['name', 'php_name', 'substitute', 'is_unicode', 'order'],
            [
                ['Big5', 'CP950', 63, false, 16],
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

        $this->batchInsert('accept_language', ['rule', 'language_id'], [
            ['zh-hk', $chinese],
            ['zh-mo', $chinese],
            ['zh-tw', $chinese],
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
        $this->delete('charset', ['id' => array_map(
            static fn (array $_): int => $_[0],
            $this->getChineseCharsetIds(),
        ),
        ]);

        return true;
    }

    public function getChineseLanguageId(): int
    {
        return $this->key2id('language', 'zh-TW', 'lang');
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
            static fn (array $row): array => [TypeHelper::int($row['id']), $row['php_name'] === 'CP950'],
            (new Query())
                ->select('*')
                ->from('charset')
                ->where(['php_name' => ['CP950']])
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
