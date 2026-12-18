<?php

/**
 * @copyright Copyright (C) 2015-2022 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

use app\components\db\Migration;
use app\components\helpers\TypeHelper;
use yii\db\Query;

final class m220805_012235_korean extends Migration
{
    /**
     * @inheritdoc
     */
    #[Override]
    public function safeUp()
    {
        $this->insert('{{%language}}', [
            'lang' => 'ko-KR',
            'name' => '한국어',
            'name_en' => 'Korean',
            'support_level_id' => 4,
        ]);

        $this->batchInsert(
            'charset',
            ['name', 'php_name', 'substitute', 'is_unicode', 'order'],
            [
                ['UHC', 'CP949', 63, false, 17],
                ['EUC-KR', 'EUC-KR', 63, false, 18],
            ],
        );

        $korean = $this->getKoreanLanguageId();
        $this->batchInsert(
            'language_charset',
            ['language_id', 'charset_id', 'is_win_acp'],
            array_map(
                static fn (array $_): array => [$korean, $_[0], $_[1]],
                $this->getCharsetIds(),
            ),
        );

        $this->insert('accept_language', [
            'rule' => 'ko*',
            'language_id' => $korean,
        ]);

        return true;
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function safeDown()
    {
        $korean = $this->getKoreanLanguageId();
        $this->delete('accept_language', ['language_id' => $korean]);
        $this->delete('language_charset', ['language_id' => $korean]);
        $this->delete('language', ['id' => $korean]);
        $this->delete(
            'charset',
            [
                'id' => array_map(
                    static fn (array $_): int => $_[0],
                    $this->getKoreanCharsetIds(),
                ),
            ],
        );

        return true;
    }

    public function getKoreanLanguageId(): int
    {
        return $this->key2id('language', 'ko-KR', 'lang');
    }

    /**
     * @return array<array{int, bool}>
     */
    public function getCharsetIds(): array
    {
        return array_merge(
            $this->getKoreanCharsetIds(),
            $this->getUnicodeCharsetIds(),
        );
    }

    /**
     * @return array<array{int, bool}>
     */
    public function getKoreanCharsetIds(): array
    {
        return array_map(
            static fn (array $row): array => [TypeHelper::int($row['id']), $row['php_name'] === 'CP949'],
            (new Query())
                ->select('*')
                ->from('charset')
                ->where(['php_name' => ['CP949', 'EUC-KR']])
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
