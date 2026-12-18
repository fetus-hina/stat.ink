<?php

/**
 * @copyright Copyright (C) 2023-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "translate_source_message".
 *
 * @property int $id
 * @property string $category
 * @property string $message
 *
 * @property TranslateMessage[] $translateMessages
 */
final class TranslateSourceMessage extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'translate_source_message';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['category', 'message'], 'required'],
            [['message'], 'string'],
            [['category'], 'string', 'max' => 255],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'category' => 'Category',
            'message' => 'Message',
        ];
    }

    /**
     * @return ActiveQuery<TranslateMessage>
     */
    public function getTranslateMessages(): ActiveQuery
    {
        return $this->hasMany(TranslateMessage::class, ['id' => 'id']);
    }
}
