<?php

/**
 * @copyright Copyright (C) 2015-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "fest_title_gender".
 *
 * @property int $title_id
 * @property int $gender_id
 * @property string $name
 *
 * @property FestTitle $title
 * @property Gender $gender
 */
final class FestTitleGender extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'fest_title_gender';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['title_id', 'gender_id', 'name'], 'required'],
            [['title_id', 'gender_id'], 'integer'],
            [['name'], 'string', 'max' => 32],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'title_id' => 'Title ID',
            'gender_id' => 'Gender ID',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<FestTitle>
     */
    public function getTitle(): ActiveQuery
    {
        return $this->hasOne(FestTitle::class, ['id' => 'title_id']);
    }

    /**
     * @return ActiveQuery<Gender>
     */
    public function getGender(): ActiveQuery
    {
        return $this->hasOne(Gender::class, ['id' => 'gender_id']);
    }
}
