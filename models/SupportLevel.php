<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use app\models\traits\SupportLevelTrait;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "support_level".
 *
 * @property int $id
 * @property string $name
 *
 * @property Language[] $languages
 */
final class SupportLevel extends ActiveRecord
{
    use SupportLevelTrait;

    #[Override]
    public static function tableName(): string
    {
        return 'support_level';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['name'], 'string', 'max' => 32],
            [['id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Language>
     */
    public function getLanguages(): ActiveQuery
    {
        return $this->hasMany(Language::class, ['support_level_id' => 'id']);
    }
}
