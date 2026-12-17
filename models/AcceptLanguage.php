<?php

/**
 * @copyright Copyright (C) 2019-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\query\AcceptLanguageQuery;
use app\models\traits\AcceptLanguageTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "accept_language".
 *
 * @property int $id
 * @property string $rule
 * @property int $language_id
 *
 * @property Language $language
 */
final class AcceptLanguage extends ActiveRecord
{
    use AcceptLanguageTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'accept_language';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['rule', 'language_id'], 'required'],
            [['language_id'], 'default', 'value' => null],
            [['language_id'], 'integer'],
            [['rule'], 'string', 'max' => 17],
            [['rule'], 'unique'],
            [['language_id'], 'exist', 'skipOnError' => true, 'targetClass' => Language::class, 'targetAttribute' => ['language_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'rule' => 'Rule',
            'language_id' => 'Language ID',
        ];
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getLanguage(): ActiveQuery
    {
        return $this->hasOne(Language::class, ['id' => 'language_id']);
    }

    #[Override]
    public static function find(): AcceptLanguageQuery
    {
        return new AcceptLanguageQuery(self::class);
    }
}
