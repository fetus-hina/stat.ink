<?php

/**
 * @copyright Copyright (C) 2018-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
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
    public const int FULL = 1;
    public const int ALMOST = 2;
    public const int PARTIAL = 3;
    public const int FEW = 4;
    public const int MACHINE = 5;

    /**
     * @inheritdoc
     */
    #[Override]
    public static function tableName()
    {
        return 'support_level';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules()
    {
        return [
            [['id', 'name'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['name'], 'string', 'max' => 32],
            [['id'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery
     */
    public function getLanguages()
    {
        return $this->hasMany(Language::class, ['support_level_id' => 'id']);
    }
}
