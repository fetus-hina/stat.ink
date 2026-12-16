<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "charset".
 *
 * @property int $id
 * @property string $name
 * @property string $php_name
 * @property int $substitute
 * @property bool $is_unicode
 * @property int $order
 * @property string $http_name
 *
 * @property LanguageCharset[] $languageCharsets
 * @property Language[] $languages
 */
final class Charset extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'charset';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['substitute'], 'default', 'value' => 63],
            [['is_unicode'], 'default', 'value' => 0],
            [['name', 'php_name', 'order', 'http_name'], 'required'],
            [['substitute', 'order'], 'default', 'value' => null],
            [['substitute', 'order'], 'integer'],
            [['is_unicode'], 'boolean'],
            [['name', 'php_name', 'http_name'], 'string', 'max' => 32],
            [['order'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'php_name' => 'Php Name',
            'substitute' => 'Substitute',
            'is_unicode' => 'Is Unicode',
            'order' => 'Order',
            'http_name' => 'Http Name',
        ];
    }

    /**
     * @return ActiveQuery<LanguageCharset>
     */
    public function getLanguageCharsets(): ActiveQuery
    {
        return $this->hasMany(LanguageCharset::class, ['charset_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getLanguages(): ActiveQuery
    {
        return $this->hasMany(Language::class, ['id' => 'language_id'])->viaTable('language_charset', ['charset_id' => 'id']);
    }
}
