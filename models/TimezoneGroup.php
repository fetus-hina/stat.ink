<?php

/**
 * @copyright Copyright (C) 2017-2026 AIZAWA Hina
 * @license https://github.com/fetus-hina/stat.ink/blob/master/LICENSE MIT
 */

declare(strict_types=1);

namespace app\models;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

use const SORT_ASC;

/**
 * This is the model class for table "timezone_group".
 *
 * @property int $id
 * @property int $order
 * @property string $name
 *
 * @property Timezone[] $timezones
 */
final class TimezoneGroup extends ActiveRecord
{
    #[Override]
    public static function find(): ActiveQuery
    {
        return parent::find()
            ->with('timezones')
            ->orderBy([
                'order' => SORT_ASC,
            ]);
    }

    #[Override]
    public static function tableName(): string
    {
        return 'timezone_group';
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function rules(): array
    {
        return [
            [['order', 'name'], 'required'],
            [['order'], 'default', 'value' => null],
            [['order'], 'integer'],
            [['name'], 'string', 'max' => 255],
            [['order'], 'unique'],
        ];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'order' => 'Order',
            'name' => 'Name',
        ];
    }

    /**
     * @return ActiveQuery<Timezone>
     */
    public function getTimezones(): ActiveQuery
    {
        return $this->hasMany(Timezone::class, ['group_id' => 'id']);
    }
}
