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
 * This is the model class for table "result3".
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property bool $is_win
 * @property bool $aggregatable
 * @property string $label_color
 *
 * @property Battle3[] $battle3s
 */
final class Result3 extends ActiveRecord
{
    #[Override]
    public static function tableName(): string
    {
        return 'result3';
    }

    #[Override]
    public function rules(): array
    {
        return [
            [['id', 'key', 'name', 'is_win', 'aggregatable', 'label_color'], 'required'],
            [['id'], 'default', 'value' => null],
            [['id'], 'integer'],
            [['is_win', 'aggregatable'], 'boolean'],
            [['key', 'name', 'label_color'], 'string', 'max' => 32],
            [['key'], 'unique'],
            [['id'], 'unique'],
        ];
    }

    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'key' => 'Key',
            'name' => 'Name',
            'is_win' => 'Is Win',
            'aggregatable' => 'Aggregatable',
            'label_color' => 'Label Color',
        ];
    }

    /**
     * @return ActiveQuery<Battle3>
     */
    public function getBattle3s(): ActiveQuery
    {
        return $this->hasMany(Battle3::class, ['result_id' => 'id']);
    }
}
