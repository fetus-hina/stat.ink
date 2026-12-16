<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\LanguageTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "language".
 *
 * @property int $id
 * @property string $lang
 * @property string $name
 * @property string $name_en
 * @property int $support_level_id
 *
 * @property AcceptLanguage[] $acceptLanguages
 * @property Charset[] $charsets
 * @property LanguageCharset[] $languageCharsets
 * @property Slack[] $slacks
 * @property SupportLevel $supportLevel
 * @property User[] $users
 * @property User[] $users0
 */
final class Language extends ActiveRecord
{
    use LanguageTrait;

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
            [['support_level_id'], 'exist', 'skipOnError' => true, 'targetClass' => SupportLevel::class, 'targetAttribute' => ['support_level_id' => 'id']],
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

    /**
     * @return ActiveQuery<AcceptLanguage>
     */
    public function getAcceptLanguages(): ActiveQuery
    {
        return $this->hasMany(AcceptLanguage::class, ['language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Charset>
     */
    public function getCharsets(): ActiveQuery
    {
        return $this->hasMany(Charset::class, ['id' => 'charset_id'])->viaTable('language_charset', ['language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<LanguageCharset>
     */
    public function getLanguageCharsets(): ActiveQuery
    {
        return $this->hasMany(LanguageCharset::class, ['language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<Slack>
     */
    public function getSlacks(): ActiveQuery
    {
        return $this->hasMany(Slack::class, ['language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<SupportLevel>
     */
    public function getSupportLevel(): ActiveQuery
    {
        return $this->hasOne(SupportLevel::class, ['id' => 'support_level_id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers(): ActiveQuery
    {
        return $this->hasMany(User::class, ['default_language_id' => 'id']);
    }

    /**
     * @return ActiveQuery<User>
     */
    public function getUsers0(): ActiveQuery
    {
        return $this->hasMany(User::class, ['email_lang_id' => 'id']);
    }
}
