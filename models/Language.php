<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use UnexpectedValueException;
use app\models\query\LanguageQuery;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use function preg_match;
use function strtolower;
use function vsprintf;

/**
 * This is the model class for table "language".
 *
 * @property int $id
 * @property string $lang
 * @property string $name
 * @property string $name_en
 * @property int $support_level_id
 *
 * @property SupportLevel $supportLevel
 * @property LanguageCharset[] $languageCharsets
 * @property Charset[] $charsets
 * @property Slack[] $slacks
 * @property User[] $users
 *
 * @property-read string[] $htmlClasses
 * @property-read string $countryCode
 * @property-read string $languageCode
 * @property-read string $languageId
 */
final class Language extends ActiveRecord
{
    #[Override]
    public static function find(): LanguageQuery
    {
        return new LanguageQuery(static::class);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'language';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['lang', 'name', 'name_en', 'support_level_id'], 'required'],
            [['support_level_id'], 'default', 'value' => null],
            [['support_level_id'], 'integer'],
            [['lang', 'name', 'name_en'], 'string', 'max' => 32],
            [['lang'], 'unique'],
            [['name_en'], 'unique'],
            [['name'], 'unique'],
            [['support_level_id'], 'exist', 'skipOnError' => true,
                'targetClass' => SupportLevel::class,
                'targetAttribute' => ['support_level_id' => 'id'],
            ],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'lang' => 'Lang',
            'name' => 'Name',
            'name_en' => 'Name En',
            'support_level_id' => 'Support Level ID',
        ];
    }

    public function getLanguageId(): string
    {
        return vsprintf('%s-%s', $this->splitLangId());
    }

    public function getLanguageCode(): string
    {
        return $this->splitLangId()[0];
    }

    public function getCountryCode(): string
    {
        return strtolower($this->splitLangId()[1]);
    }

    /**
     * @return array{string, string}
     */
    private function splitLangId(): array
    {
        if (preg_match('/^(\w+)[-_](\w+)/', $this->lang, $match) !== 1) {
            throw new UnexpectedValueException('Invalid language format: ' . $this->lang);
        }

        return [
            $match[1],
            $match[2],
        ];
    }

    /**
     * @return string[]
     */
    public function getHtmlClasses(): array
    {
        return [
            'lang-' . strtolower($this->getLanguageCode()), // lang-ja
            'lang-' . strtolower($this->getLanguageId()), // lang-ja-jp
        ];
    }

    /**
     * @return ActiveQuery<SupportLevel>
     */
    public function getSupportLevel(): ActiveQuery
    {
        return $this->hasOne(SupportLevel::class, ['id' => 'support_level_id']);
    }

    /**
     * @return ActiveQuery<LanguageCharset>
     */
    public function getLanguageCharsets(): ActiveQuery
    {
        return $this->hasMany(LanguageCharset::class, ['language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Charset>
     */
    public function getCharsets(): ActiveQuery
    {
        return $this->hasMany(Charset::class, ['id' => 'charset_id'])
            ->viaTable('language_charset', ['language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Slack>
     */
    public function getSlacks(): ActiveQuery
    {
        return $this->hasMany(Slack::class, ['language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['default_language_id' => 'id']);
    }
}
