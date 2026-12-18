<?php

/**
 * @copyright Copyright (C) 2022-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "salmon_title3_alias".
 *
 * @property int $id
 * @property string $key
 * @property int $title_id
 *
 * @property SalmonTitle3 $title
 */
final class SalmonTitle3Alias extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'salmon_title3_alias';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['key', 'title_id'], 'required'],
            [['title_id'], 'default', 'value' => null],
            [['title_id'], 'integer'],
            [['key'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['title_id'], 'exist', 'skipOnError' => true, 'targetClass' => SalmonTitle3::class, 'targetAttribute' => ['title_id' => 'id']],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'title_id' => 'Title ID',
        ];
    }

    /**
     * @return ActiveQuery<SalmonTitle3>
     */
    public function getTitle(): ActiveQuery
    {
        return $this->hasOne(SalmonTitle3::class, ['id' => 'title_id']);
    }
}
