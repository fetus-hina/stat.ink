<?php

/**
 * @copyright Copyright (C) 2016-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\LanguageCharsetTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "language_charset".
 *
 * @property int $language_id
 * @property int $charset_id
 * @property bool $is_win_acp
 *
 * @property Charset $charset
 * @property Language $language
 */
final class LanguageCharset extends ActiveRecord
{
    use LanguageCharsetTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'language_charset';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['language_id', 'charset_id', 'is_win_acp'], 'required'],
            [['language_id', 'charset_id'], 'default', 'value' => null],
            [['language_id', 'charset_id'], 'integer'],
            [['is_win_acp'], 'boolean'],
            [['language_id', 'charset_id'], 'unique', 'targetAttribute' => ['language_id', 'charset_id']],
            [['charset_id'], 'exist', 'skipOnError' => true, 'targetClass' => Charset::class, 'targetAttribute' => ['charset_id' => 'id']],
            [['language_id'], 'exist', 'skipOnError' => true, 'targetClass' => Language::class, 'targetAttribute' => ['language_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'language_id' => 'Language ID',
            'charset_id' => 'Charset ID',
            'is_win_acp' => 'Is Win Acp',
        ];
    }

    /**
     * @return ActiveQuery<Charset>
     */
    public function getCharset(): ActiveQuery
    {
        return $this->hasOne(Charset::class, ['id' => 'charset_id']);
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getLanguage(): ActiveQuery
    {
        return $this->hasOne(Language::class, ['id' => 'language_id']);
    }
}
